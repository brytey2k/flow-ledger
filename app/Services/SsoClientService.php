<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\Auth\IdTokenIdentity;
use App\Data\Auth\SsoUserClaimsDto;
use App\Support\Auth\IdpFailure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\Token\Plain;
use Lcobucci\JWT\Validation\Constraint\IssuedBy;
use Lcobucci\JWT\Validation\Constraint\PermittedFor;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Lcobucci\JWT\Validation\RequiredConstraintsViolated;
use Lcobucci\JWT\Validation\Validator;
use RuntimeException;
use Throwable;

class SsoClientService
{
    // ── HTTP Client ──────────────────────────────────────────────────────────

    public function idpHttp(): PendingRequest
    {
        return config('sso.verify_ssl') ? Http::withOptions([]) : Http::withoutVerifying();
    }

    // ── PKCE ─────────────────────────────────────────────────────────────────

    /** @return array{verifier: string, challenge: string} */
    public function generatePkce(): array
    {
        $verifier = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        return ['verifier' => $verifier, 'challenge' => $challenge];
    }

    // ── State (CSRF) ──────────────────────────────────────────────────────────

    public function generateState(): string
    {
        $state = Str::random(40);
        Cache::put("sso_state:{$state}", true, now()->addMinutes(5));

        return $state;
    }

    public function validateAndConsumeState(string $state): bool
    {
        return Cache::pull("sso_state:{$state}") !== null;
    }

    // ── Nonce (ID token replay protection) ────────────────────────────────────

    /** Mints a nonce bound to the authorization request's state; the ID token must echo it back. */
    public function generateNonce(string $state): string
    {
        $nonce = Str::random(40);
        Cache::put("sso_nonce:{$state}", $nonce, now()->addMinutes(5));

        return $nonce;
    }

    public function pullNonce(string $state): string|null
    {
        $nonce = Cache::pull("sso_nonce:{$state}");

        return is_string($nonce) && $nonce !== '' ? $nonce : null;
    }

    // ── Authorization URL ─────────────────────────────────────────────────────

    /**
     * @param string $state
     * @param string $codeChallenge
     * @param string|null|null $nonce
     * @param bool $requireSecondStep Ask the IdP for a two-step code (`acr_values=mfa`) if this sign-in had none.
     *                                Someone already signed in there is asked for the code only.
     */
    public function buildAuthorizationUrl(string $state, string $codeChallenge, string|null $nonce = null, bool $requireSecondStep = false): string
    {
        /** @var list<string> $scopes */
        $scopes = (array) config('sso.scopes');

        $params = http_build_query(array_filter([
            'response_type' => 'code',
            'client_id' => config()->string('sso.client_id'),
            'redirect_uri' => config()->string('sso.redirect_uri'),
            'scope' => implode(' ', $scopes),
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
            // Resource Indicator (RFC 8707): scope the resulting access token's
            // `aud` to this product so it cannot be replayed against a sibling app.
            'resource' => config()->string('sso.product_slug'),
            'nonce' => $nonce,
            'acr_values' => $requireSecondStep ? IdTokenIdentity::SECOND_STEP : null,
        ], static fn(mixed $value): bool => $value !== null));

        return rtrim(config()->string('sso.idp_url'), '/') . '/oauth/authorize?' . $params;
    }

    // ── Token Exchange ────────────────────────────────────────────────────────

    /** @return array{access_token: string, id_token?: string, refresh_token?: string, token_type: string} */
    public function exchangeCodeForTokens(string $code, string $codeVerifier): array
    {
        try {
            $response = $this->idpHttp()->asForm()->post(
                rtrim(config()->string('sso.idp_internal_url'), '/') . '/oauth/token',
                [
                    'grant_type' => 'authorization_code',
                    'client_id' => config()->string('sso.client_id'),
                    'client_secret' => config()->string('sso.client_secret'),
                    'redirect_uri' => config()->string('sso.redirect_uri'),
                    'code' => $code,
                    'code_verifier' => $codeVerifier,
                    // Resource Indicator (RFC 8707): must match the value sent on the
                    // authorization request so the IDP narrows `aud` to this product.
                    'resource' => config()->string('sso.product_slug'),
                ],
            );
        } catch (ConnectionException $e) {
            // An IdP outage must surface as a handled sign-in failure, not an HTTP 500.
            throw new RuntimeException('Token exchange with IDP failed: IDP unreachable.', previous: $e);
        }

        if ($response->failed()) {
            throw new RuntimeException('Token exchange with IDP failed: ' . IdpFailure::describe($response));
        }

        $json = $response->json();
        /** @var array{access_token: string, id_token?: string, refresh_token?: string, token_type: string} $json */
        $json = is_array($json) ? $json : [];

        return $json;
    }

    // ── ID Token Validation ───────────────────────────────────────────────────

    /**
     * Validates the ID token (signature by `kid`, issuer, audience, expiry) and that it echoes the nonce sent with
     * the authorization request. Returns its `sub`, so the caller can bind it to the userinfo identity, and how the
     * person signed in (`amr`, `auth_time`), which only the signed ID token can vouch for.
     *
     * @param string $idToken
     * @param string $expectedNonce
     *
     * @throws RuntimeException
     */
    public function validateIdToken(string $idToken, string $expectedNonce): IdTokenIdentity
    {
        if ($idToken === '') {
            throw new RuntimeException('ID token is empty.');
        }

        $issuer = rtrim(config()->string('sso.idp_url'), '/') ?: throw new RuntimeException('SSO IDP URL is not configured.');
        $audience = config()->string('sso.client_id') ?: throw new RuntimeException('SSO client ID is not configured.');

        try {
            $token = (new Parser(new JoseEncoder()))->parse($idToken);
        } catch (Throwable $e) {
            throw new RuntimeException('ID token is malformed.', previous: $e);
        }

        if (! $token instanceof Plain || $token->headers()->get('alg') !== 'RS256') {
            throw new RuntimeException('ID token must be an RS256 JWT.');
        }

        $kid = $token->headers()->get('kid');
        $pem = $this->getIdpPublicKeyPem(is_string($kid) && $kid !== '' && strlen($kid) <= 100 ? $kid : null);

        if ($pem === '') {
            throw new RuntimeException('IDP public key PEM is empty.');
        }

        try {
            (new Validator())->assert(
                $token,
                new SignedWith(new Sha256(), InMemory::plainText($pem)),
                new IssuedBy($issuer),
                new PermittedFor($audience),
            );
        } catch (RequiredConstraintsViolated $e) {
            throw new RuntimeException('ID token validation failed: ' . $e->getMessage());
        }

        if ($token->isExpired(now()->toDateTimeImmutable())) {
            throw new RuntimeException('ID token has expired.');
        }

        if ($expectedNonce === '' || $token->claims()->get('nonce') !== $expectedNonce) {
            throw new RuntimeException('ID token nonce does not match the authorization request.');
        }

        $sub = $token->claims()->get('sub');

        if (! is_string($sub) || $sub === '') {
            throw new RuntimeException('ID token has no subject.');
        }

        $amr = $token->claims()->get('amr');
        $authTime = $token->claims()->get('auth_time');

        return new IdTokenIdentity(
            sub: $sub,
            amr: is_array($amr) ? array_values(array_filter($amr, is_string(...))) : [],
            authTime: is_int($authTime) ? $authTime : null,
        );
    }

    // ── UserInfo ──────────────────────────────────────────────────────────────

    public function fetchUserInfo(string $accessToken): SsoUserClaimsDto
    {
        try {
            $response = $this->idpHttp()->withToken($accessToken)
                ->get(rtrim(config()->string('sso.idp_internal_url'), '/') . '/oauth/userinfo');
        } catch (ConnectionException $e) {
            throw new RuntimeException('Failed to fetch userinfo from IDP: IDP unreachable.', previous: $e);
        }

        if ($response->failed()) {
            throw new RuntimeException('Failed to fetch userinfo from IDP: ' . IdpFailure::describe($response));
        }

        $raw = $response->json();

        /** @var array{sub?: string, email?: string, name?: string, email_verified?: bool, tenant_id?: int|string, products?: list<string|array{slug?: string}>} $data */
        $data = is_array($raw) ? $raw : [];

        /** @var list<string> $products */
        $products = array_values(array_filter(array_map(
            fn(mixed $product): string => match (true) {
                is_string($product) => $product,
                is_string($product['slug'] ?? null) => $product['slug'],
                default => '',
            },
            (array) ($data['products'] ?? []),
        ), fn(string $slug): bool => $slug !== ''));

        return new SsoUserClaimsDto(
            sub: $data['sub'] ?? '',
            email: $data['email'] ?? '',
            name: $data['name'] ?? '',
            email_verified: $data['email_verified'] ?? false,
            tenant_id: isset($data['tenant_id']) ? (string) $data['tenant_id'] : null,
            products: $products,
        );
    }

    // ── Public Key (JWKS) ─────────────────────────────────────────────────────

    /**
     * Returns the PEM for the IdP signing key named by `$kid`, or the first RSA key when the token carries no `kid`.
     * Keys are cached per kid in the shared (non-tenant) store. An unknown kid fetches the JWKS again, at most once
     * per cooldown, so a key IAM has just rotated in works at once and made-up kids cannot turn every request into a
     * call to the IdP. While the IdP is unreachable, a key seen before keeps working.
     *
     * @param string|null|null $kid
     */
    public function getIdpPublicKeyPem(string|null $kid = null): string
    {
        $cache = $this->jwksCache();

        if ($kid === null) {
            return (string) $cache->remember('sso_idp_public_key', now()->addHour(), fn(): string => $this->fetchFirstPem());
        }

        $cached = $cache->get($this->jwksKeyCacheKey($kid));

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $stale = $cache->get($this->jwksKeyCacheKey($kid) . '.stale');
        $stale = is_string($stale) && $stale !== '' ? $stale : null;

        $cooldown = now()->addSeconds(config()->integer('sso.jwks_refetch_cooldown_seconds', 30));

        if (! $cache->add('sso_jwks_refetch_cooldown', true, $cooldown)) {
            // Inside the cooldown the last fetch decides: if it failed (IdP outage) a key seen before is still
            // trusted, otherwise an uncached kid is simply unknown (it may have been withdrawn).
            return ($cache->has('sso_jwks_outage') ? $stale : null) ?? throw new RuntimeException('Unknown signing key.');
        }

        try {
            $keys = $this->fetchJwks();
        } catch (RuntimeException $e) {
            $cache->put('sso_jwks_outage', true, $cooldown);

            return $stale ?? throw $e;
        }

        foreach ($keys as $keyId => $pem) {
            // PHP turns a numeric kid such as IAM's "1" into an integer array key; it is still the string kid.
            $keyId = (string) $keyId;
            $cache->put($this->jwksKeyCacheKey($keyId), $pem, now()->addMinutes(15));
            // Signing keys are public and rotate rarely; a long-lived copy covers IdP outages (see above).
            $cache->put($this->jwksKeyCacheKey($keyId) . '.stale', $pem, now()->addDay());
        }

        $pem = $cache->get($this->jwksKeyCacheKey($kid));

        if (! is_string($pem) || $pem === '') {
            throw new RuntimeException('No matching RSA key found in IDP JWKS response.');
        }

        return $pem;
    }

    /**
     * The `kid` in a JWT's header, read before the token is verified so the right key can verify it. Null when the
     * header has none (or an unusable one), which picks the IdP's first key.
     *
     * @param string $rawToken
     */
    public static function keyIdOf(string $rawToken): string|null
    {
        $header = json_decode((string) base64_decode(strtr(explode('.', $rawToken)[0], '-_', '+/'), true), true);
        $kid = is_array($header) ? ($header['kid'] ?? null) : null;

        // A numeric kid such as IAM's "1" may arrive as a JSON number.
        return (is_string($kid) || is_int($kid)) && (string) $kid !== '' && strlen((string) $kid) <= 100 ? (string) $kid : null;
    }

    private function jwksCache(): Repository
    {
        // An explicit store name bypasses the tenant cache tagging: the IdP's keys are not per tenant.
        return Cache::store(config()->string('cache.default'));
    }

    private function jwksKeyCacheKey(string $kid): string
    {
        return 'sso_jwks_key.' . hash('sha256', config()->string('sso.jwks_uri') . '|' . $kid);
    }

    private function fetchFirstPem(): string
    {
        $keys = $this->fetchJwks();

        if ($keys === []) {
            throw new RuntimeException('No suitable RSA key found in IDP JWKS response.');
        }

        return reset($keys);
    }

    /**
     * Fetches the JWKS and converts every RSA signing key to PEM, keyed by kid (keys without a kid get "").
     *
     * @return array<array-key, string> A numeric kid such as "1" comes back as an int key
     */
    private function fetchJwks(): array
    {
        try {
            $response = $this->idpHttp()->get(config()->string('sso.jwks_uri'));
        } catch (ConnectionException $e) {
            throw new RuntimeException('Failed to fetch JWKS from IDP: IDP unreachable.', previous: $e);
        }

        if ($response->failed()) {
            throw new RuntimeException('Failed to fetch JWKS from IDP.');
        }

        $pems = [];

        foreach ((array) ($response->json('keys') ?? []) as $key) {
            if (! is_array($key)) {
                continue;
            }
            /** @var array{kty?: string, use?: string, n?: string, e?: string, kid?: string|int} $key */
            if (($key['kty'] ?? '') === 'RSA' && ($key['use'] ?? 'sig') === 'sig') {
                $pems[(string) ($key['kid'] ?? '')] ??= $this->jwkToPem($key['n'] ?? '', $key['e'] ?? '');
            }
        }

        return $pems;
    }

    private function jwkToPem(string $n, string $e): string
    {
        $modulus = base64_decode(strtr($n, '-_', '+/'), true);
        $exponent = base64_decode(strtr($e, '-_', '+/'), true);

        if ($modulus === false || $modulus === '' || $exponent === false || $exponent === '') {
            throw new RuntimeException('Invalid RSA key in IDP JWKS response.');
        }

        if (ord($modulus[0]) > 0x7F) {
            $modulus = "\x00" . $modulus;
        }
        if (ord($exponent[0]) > 0x7F) {
            $exponent = "\x00" . $exponent;
        }

        $rsaPublicKey = $this->derSequence(
            $this->derInteger($modulus) . $this->derInteger($exponent),
        );

        $algorithmIdentifier = $this->derSequence(
            "\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00",
        );

        $spki = $this->derSequence(
            $algorithmIdentifier . $this->derBitString($rsaPublicKey),
        );

        return "-----BEGIN PUBLIC KEY-----\n"
            . wordwrap(base64_encode($spki), 64, "\n", true)
            . "\n-----END PUBLIC KEY-----";
    }

    /** @param int<0, max> $length */
    private function derLength(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }
        $bytes = '';
        $tmp = $length;
        while ($tmp > 0) {
            /** @var int<0, 255> $byte */
            $byte = $tmp & 0xFF;
            $bytes = chr($byte) . $bytes;
            $tmp >>= 8;
        }

        /** @var int<0, 255> $firstByte */
        $firstByte = 0x80 | strlen($bytes);

        return chr($firstByte) . $bytes;
    }

    private function derSequence(string $content): string
    {
        return "\x30" . $this->derLength(strlen($content)) . $content;
    }

    private function derInteger(string $value): string
    {
        return "\x02" . $this->derLength(strlen($value)) . $value;
    }

    private function derBitString(string $value): string
    {
        return "\x03" . $this->derLength(strlen($value) + 1) . "\x00" . $value;
    }
}
