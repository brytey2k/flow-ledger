<?php

declare(strict_types=1);

uses(Tests\TestCase::class);
use App\Data\Auth\SsoUserClaimsDto;
use App\Services\SsoClientService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Lcobucci\JWT\Encoding\ChainedFormatter;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use Lcobucci\JWT\Token\Builder;

const SSO_CLIENT_SERVICE_IDP_URL = 'http://iam.test:81';
const CLIENT_ID = 'flow-ledger-client';
beforeEach(function () {
    // Use the array cache driver so tests are isolated from one another.
    config(['cache.default' => 'array']);
    Cache::flush();

    config([
        'sso.idp_url' => SSO_CLIENT_SERVICE_IDP_URL,
        'sso.idp_internal_url' => SSO_CLIENT_SERVICE_IDP_URL,
        'sso.client_id' => CLIENT_ID,
        'sso.client_secret' => 'flow-ledger-secret',
        'sso.redirect_uri' => 'http://flow-ledger.test/auth/sso/callback',
        'sso.scopes' => ['openid', 'profile', 'email', 'tenant', 'products'],
        'sso.jwks_uri' => SSO_CLIENT_SERVICE_IDP_URL . '/.well-known/jwks.json',
        'sso.product_slug' => 'flow-ledger',
        'sso.verify_ssl' => false,
    ]);

    [$this->privateKeyPem, $this->publicKeyPem, $this->jwk] = generateKeypairAndJwk($this);

    $this->service = new SsoClientService();
});
test('generate pkce returns verifier and matching challenge', function () {
    $pkce = $this->service->generatePkce();

    expect($pkce)->toHaveKey('verifier');
    expect($pkce)->toHaveKey('challenge');

    $expectedChallenge = rtrim(strtr(base64_encode(hash('sha256', $pkce['verifier'], true)), '+/', '-_'), '=');
    expect($pkce['challenge'])->toBe($expectedChallenge);
});
test('generate pkce produces unique values on each call', function () {
    $first = $this->service->generatePkce();
    $second = $this->service->generatePkce();

    $this->assertNotSame($first['verifier'], $second['verifier']);
    $this->assertNotSame($first['challenge'], $second['challenge']);
});
test('generate state stores state in cache and returns it', function () {
    $state = $this->service->generateState();

    expect($state)->not->toBeEmpty();
    expect(Cache::has("sso_state:{$state}"))->toBeTrue();
});
test('validate and consume state returns true for valid state and consumes it', function () {
    $state = $this->service->generateState();

    expect($this->service->validateAndConsumeState($state))->toBeTrue();

    // Second attempt fails: state has been pulled (consumed).
    expect($this->service->validateAndConsumeState($state))->toBeFalse();
});
test('validate and consume state returns false for unknown state', function () {
    expect($this->service->validateAndConsumeState('unknown-state'))->toBeFalse();
});
test('build authorization url contains all expected parameters', function () {
    $url = $this->service->buildAuthorizationUrl('state-123', 'challenge-abc');

    expect($url)->toStartWith(SSO_CLIENT_SERVICE_IDP_URL . '/oauth/authorize?');
    $this->assertStringContainsString('response_type=code', $url);
    $this->assertStringContainsString('client_id=' . CLIENT_ID, $url);
    $this->assertStringContainsString('redirect_uri=' . urlencode('http://flow-ledger.test/auth/sso/callback'), $url);
    $this->assertStringContainsString('scope=' . urlencode('openid profile email tenant products'), $url);
    $this->assertStringContainsString('state=state-123', $url);
    $this->assertStringContainsString('code_challenge=challenge-abc', $url);
    $this->assertStringContainsString('code_challenge_method=S256', $url);
    $this->assertStringContainsString('resource=flow-ledger', $url);
});
test('build authorization url strips trailing slash from idp url', function () {
    config(['sso.idp_url' => SSO_CLIENT_SERVICE_IDP_URL . '/']);

    $url = $this->service->buildAuthorizationUrl('state-123', 'challenge-abc');

    expect($url)->toStartWith(SSO_CLIENT_SERVICE_IDP_URL . '/oauth/authorize?');
});
test('exchange code for tokens returns decoded json on success', function () {
    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/oauth/token' => Http::response([
            'access_token' => 'access-token-value',
            'id_token' => 'id-token-value',
            'refresh_token' => 'refresh-token-value',
            'token_type' => 'Bearer',
        ], 200),
    ]);

    $tokens = $this->service->exchangeCodeForTokens('auth-code', 'code-verifier');

    expect($tokens['access_token'])->toBe('access-token-value');
    expect($tokens['id_token'])->toBe('id-token-value');
    expect($tokens['refresh_token'])->toBe('refresh-token-value');
    expect($tokens['token_type'])->toBe('Bearer');
});
test('exchange code for tokens sends expected form fields', function () {
    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/oauth/token' => Http::response(['access_token' => 'a', 'token_type' => 'Bearer'], 200),
    ]);

    $this->service->exchangeCodeForTokens('auth-code', 'code-verifier');

    Http::assertSent(static fn($request): bool => $request->url() === SSO_CLIENT_SERVICE_IDP_URL . '/oauth/token'
            && $request['grant_type'] === 'authorization_code'
            && $request['client_id'] === CLIENT_ID
            && $request['client_secret'] === 'flow-ledger-secret'
            && $request['redirect_uri'] === 'http://flow-ledger.test/auth/sso/callback'
            && $request['code'] === 'auth-code'
            && $request['code_verifier'] === 'code-verifier'
            && $request['resource'] === 'flow-ledger');
});
test('exchange code for tokens throws when response failed', function () {
    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/oauth/token' => Http::response(['error' => 'invalid_grant'], 400),
    ]);

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('Token exchange with IDP failed:');

    $this->service->exchangeCodeForTokens('bad-code', 'code-verifier');
});
test('exchange code for tokens returns empty array when response json is not an array', function () {
    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/oauth/token' => Http::response('"just-a-string"', 200, ['Content-Type' => 'application/json']),
    ]);

    $tokens = $this->service->exchangeCodeForTokens('auth-code', 'code-verifier');

    expect($tokens)->toBe([]);
});
test('exchange code for tokens strips trailing slash from internal idp url', function () {
    config(['sso.idp_internal_url' => SSO_CLIENT_SERVICE_IDP_URL . '/']);

    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/oauth/token' => Http::response(['access_token' => 'a', 'token_type' => 'Bearer'], 200),
    ]);

    $this->service->exchangeCodeForTokens('auth-code', 'code-verifier');

    Http::assertSent(static fn($request): bool => $request->url() === SSO_CLIENT_SERVICE_IDP_URL . '/oauth/token');
});
test('validate id token throws when token is empty', function () {
    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('ID token is empty.');

    $this->service->validateIdToken('', 'nonce-1');
});
test('validate id token throws when public key pem is empty', function () {
    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/.well-known/jwks.json' => Http::response(['keys' => []], 200),
    ]);

    // fetchPemFromJwks will itself throw (no suitable key) before returning ''.
    // To exercise the pem === '' branch of validateIdToken specifically, prime
    // the cache directly with an empty string as a valid cached value.
    Cache::put('sso_idp_public_key', '', now()->addHour());

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('IDP public key PEM is empty.');

    $this->service->validateIdToken(ssoClientServiceMintToken($this), 'nonce-1');
});
test('validate id token succeeds for a valid token', function () {
    primeJwksCache($this);

    $token = ssoClientServiceMintToken($this);

    $this->service->validateIdToken($token, 'nonce-1');

    $this->addToAssertionCount(1);
    // No exception thrown = success.
});
test('validate id token throws when issuer is not configured', function () {
    primeJwksCache($this);

    $token = ssoClientServiceMintToken($this);

    config(['sso.idp_url' => '']);

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('SSO IDP URL is not configured.');

    $this->service->validateIdToken($token, 'nonce-1');
});
test('validate id token throws when client id is not configured', function () {
    primeJwksCache($this);

    $token = ssoClientServiceMintToken($this);

    config(['sso.client_id' => '']);

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('SSO client ID is not configured.');

    $this->service->validateIdToken($token, 'nonce-1');
});
test('validate id token throws when issuer does not match', function () {
    primeJwksCache($this);

    $token = ssoClientServiceMintToken($this, ['iss' => 'http://evil.test']);

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('ID token validation failed:');

    $this->service->validateIdToken($token, 'nonce-1');
});
test('validate id token throws when audience does not match', function () {
    primeJwksCache($this);

    $token = ssoClientServiceMintToken($this, ['aud' => 'some-other-client']);

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('ID token validation failed:');

    $this->service->validateIdToken($token, 'nonce-1');
});
test('validate id token throws when signed by a different key', function () {
    primeJwksCache($this);

    [$otherPrivateKeyPem] = generateKeypairAndJwk($this);

    $token = ssoClientServiceMintToken($this, [], $otherPrivateKeyPem);

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('ID token validation failed:');

    $this->service->validateIdToken($token, 'nonce-1');
});
test('validate id token throws when token has expired', function () {
    primeJwksCache($this);

    $now = time();
    $token = ssoClientServiceMintToken($this, [
        'iat' => $now - 7200,
        'exp' => $now - 3600,
    ]);

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('ID token has expired.');

    $this->service->validateIdToken($token, 'nonce-1');
});
test('validate id token returns the subject and how the person signed in', function () {
    primeJwksCache($this);

    $identity = $this->service->validateIdToken(ssoClientServiceMintToken($this, ['amr' => ['pwd', 'otp', 'mfa'], 'auth_time' => 1_700_000_000]), 'nonce-1');

    expect($identity->sub)->toBe('user-123')
        ->and($identity->amr)->toBe(['pwd', 'otp', 'mfa'])
        ->and($identity->authTime)->toBe(1_700_000_000)
        ->and($identity->usedSecondStep())->toBeTrue();
});
test('validate id token tolerates a token without amr or auth_time', function () {
    primeJwksCache($this);

    $identity = $this->service->validateIdToken(ssoClientServiceMintToken($this), 'nonce-1');

    expect($identity->amr)->toBe([])
        ->and($identity->authTime)->toBeNull()
        ->and($identity->usedSecondStep())->toBeFalse();
});
test('validate id token refuses a token whose nonce does not match the sign-in', function (string|null $nonce) {
    primeJwksCache($this);

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('nonce');

    $this->service->validateIdToken(ssoClientServiceMintToken($this, ['nonce' => $nonce]), 'nonce-1');
})->with([
    'another sign-in\'s nonce' => 'nonce-2',
    'no nonce' => null,
]);
test('validate id token refuses a token when no nonce was expected', function () {
    primeJwksCache($this);

    $this->expectException(RuntimeException::class);

    $this->service->validateIdToken(ssoClientServiceMintToken($this), '');
});
test('validate id token picks the signing key named by the token kid', function () {
    [$otherPrivateKeyPem, , $otherJwk] = generateKeypairAndJwk($this);
    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/.well-known/jwks.json' => Http::response(['keys' => [
            [...$this->jwk, 'kid' => 'old'],
            [...$otherJwk, 'kid' => 'new'],
        ]], 200),
    ]);

    $identity = $this->service->validateIdToken(ssoClientServiceMintToken($this, [], $otherPrivateKeyPem, 'new'), 'nonce-1');

    expect($identity->sub)->toBe('user-123');
});
test('a numeric kid, as IAM publishes, is found in the JWKS', function () {
    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/.well-known/jwks.json' => Http::response(['keys' => [[...$this->jwk, 'kid' => '1']]], 200),
    ]);

    expect(trim($this->service->getIdpPublicKeyPem('1')))->toBe(trim($this->publicKeyPem));
});
test('a key rotated in at the IdP is fetched at once, and unknown kids refetch at most once per cooldown', function () {
    $calls = 0;
    Http::fake(function () use (&$calls) {
        $calls++;

        return Http::response(['keys' => [[...$this->jwk, 'kid' => 'current']]], 200);
    });

    expect($this->service->getIdpPublicKeyPem('current'))->not->toBe('')
        ->and($calls)->toBe(1);

    expect(fn() => $this->service->getIdpPublicKeyPem('made-up'))->toThrow(RuntimeException::class);
    expect(fn() => $this->service->getIdpPublicKeyPem('also-made-up'))->toThrow(RuntimeException::class, 'Unknown signing key.');
    expect($calls)->toBe(1);
});
test('a key seen before keeps working while the IdP cannot be reached', function () {
    $store = Cache::store(config()->string('cache.default'));
    $store->put('sso_jwks_key.' . hash('sha256', config()->string('sso.jwks_uri') . '|k1') . '.stale', 'PEM-FROM-BEFORE', now()->addHour());

    Http::fake(fn() => throw new Illuminate\Http\Client\ConnectionException('down'));

    expect($this->service->getIdpPublicKeyPem('k1'))->toBe('PEM-FROM-BEFORE');

    // A kid never seen before is not rescued by the outage.
    expect(fn() => $this->service->getIdpPublicKeyPem('never-seen'))->toThrow(RuntimeException::class);
});
test('build authorization url carries the nonce, and asks for a second step only on a step-up', function () {
    $plain = $this->service->buildAuthorizationUrl('state-123', 'challenge-abc', 'nonce-xyz');
    $stepUp = $this->service->buildAuthorizationUrl('state-123', 'challenge-abc', 'nonce-xyz', true);

    expect($plain)->toContain('nonce=nonce-xyz')->not->toContain('acr_values')
        ->and($stepUp)->toContain('acr_values=mfa');
});
test('a failed token exchange reports the status and error code, never the response body', function () {
    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/oauth/token' => Http::response(['error' => 'invalid_client', 'error_description' => 'client_secret abc123 is wrong'], 401),
    ]);

    try {
        $this->service->exchangeCodeForTokens('code', 'verifier');
        $this->fail('Expected an exception.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toContain('HTTP 401 (invalid_client)')->not->toContain('abc123');
    }
});
test('an unreachable IdP during the token exchange is a handled failure', function () {
    Http::fake(fn() => throw new Illuminate\Http\Client\ConnectionException('cURL error 7'));

    expect(fn() => $this->service->exchangeCodeForTokens('code', 'verifier'))
        ->toThrow(RuntimeException::class, 'IDP unreachable');
});
test('fetch user info returns dto with expected claims', function () {
    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/oauth/userinfo' => Http::response([
            'sub' => 'user-123',
            'email' => 'jane@example.com',
            'name' => 'Jane Doe',
            'email_verified' => true,
            'tenant_id' => 42,
            'products' => ['flow-ledger', 'giving'],
        ], 200),
    ]);

    $dto = $this->service->fetchUserInfo('access-token-value');

    expect($dto)->toBeInstanceOf(SsoUserClaimsDto::class);
    expect($dto->sub)->toBe('user-123');
    expect($dto->email)->toBe('jane@example.com');
    expect($dto->name)->toBe('Jane Doe');
    expect($dto->email_verified)->toBeTrue();
    expect($dto->tenant_id)->toBe('42');
    expect($dto->products)->toBe(['flow-ledger', 'giving']);
});
test('fetch user info sends bearer token and hits expected endpoint', function () {
    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/oauth/userinfo' => Http::response(['sub' => 'user-123'], 200),
    ]);

    $this->service->fetchUserInfo('my-access-token');

    Http::assertSent(static fn($request): bool => $request->url() === SSO_CLIENT_SERVICE_IDP_URL . '/oauth/userinfo'
            && $request->hasHeader('Authorization', 'Bearer my-access-token'));
});
test('fetch user info throws when response failed', function () {
    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/oauth/userinfo' => Http::response(['error' => 'invalid_token'], 401),
    ]);

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('Failed to fetch userinfo from IDP:');

    $this->service->fetchUserInfo('expired-token');
});
test('fetch user info defaults missing claims gracefully', function () {
    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/oauth/userinfo' => Http::response([], 200),
    ]);

    $dto = $this->service->fetchUserInfo('access-token-value');

    expect($dto->sub)->toBe('');
    expect($dto->email)->toBe('');
    expect($dto->name)->toBe('');
    expect($dto->email_verified)->toBeFalse();
    expect($dto->tenant_id)->toBeNull();
    expect($dto->products)->toBe([]);
});
test('fetch user info returns empty claims when response json is not an array', function () {
    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/oauth/userinfo' => Http::response('"not-an-object"', 200, ['Content-Type' => 'application/json']),
    ]);

    $dto = $this->service->fetchUserInfo('access-token-value');

    expect($dto->sub)->toBe('');
    expect($dto->products)->toBe([]);
});
test('fetch user info extracts product slugs from mixed string and object shapes', function () {
    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/oauth/userinfo' => Http::response([
            'sub' => 'user-123',
            'products' => [
                'flow-ledger',
                ['slug' => 'giving'],
                ['slug' => 123], // non-string slug -> filtered to ''
                ['no_slug_key' => 'x'], // missing slug -> filtered to ''
                42, // neither string nor array-with-slug -> filtered to ''
            ],
        ], 200),
    ]);

    $dto = $this->service->fetchUserInfo('access-token-value');

    expect($dto->products)->toBe(['flow-ledger', 'giving']);
});
test('get idp public key pem fetches and caches the pem', function () {
    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/.well-known/jwks.json' => Http::response(['keys' => [$this->jwk]], 200),
    ]);

    $pem = $this->service->getIdpPublicKeyPem();

    $this->assertStringContainsString('-----BEGIN PUBLIC KEY-----', $pem);
    $this->assertStringContainsString('-----END PUBLIC KEY-----', $pem);
    expect(Cache::has('sso_idp_public_key'))->toBeTrue();
});
test('get idp public key pem reuses cached value without refetching', function () {
    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/.well-known/jwks.json' => Http::response(['keys' => [$this->jwk]], 200),
    ]);

    $first = $this->service->getIdpPublicKeyPem();
    $second = $this->service->getIdpPublicKeyPem();

    expect($second)->toBe($first);
    Http::assertSentCount(1);
});
test('get idp public key pem throws when jwks request fails', function () {
    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/.well-known/jwks.json' => Http::response('Server Error', 500),
    ]);

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('Failed to fetch JWKS from IDP.');

    $this->service->getIdpPublicKeyPem();
});
test('get idp public key pem throws when no rsa signing key present', function () {
    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/.well-known/jwks.json' => Http::response(['keys' => [
            ['kty' => 'EC', 'use' => 'sig', 'n' => 'x', 'e' => 'y'],
            ['kty' => 'RSA', 'use' => 'enc', 'n' => 'x', 'e' => 'y'],
            'not-an-array-entry',
        ]], 200),
    ]);

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('No suitable RSA key found in IDP JWKS response.');

    $this->service->getIdpPublicKeyPem();
});
test('get idp public key pem treats missing use field as signing key', function () {
    $jwk = $this->jwk;
    unset($jwk['use']);

    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/.well-known/jwks.json' => Http::response(['keys' => [$jwk]], 200),
    ]);

    $pem = $this->service->getIdpPublicKeyPem();

    $this->assertStringContainsString('-----BEGIN PUBLIC KEY-----', $pem);
});
test('get idp public key pem handles missing keys field', function () {
    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/.well-known/jwks.json' => Http::response([], 200),
    ]);

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('No suitable RSA key found in IDP JWKS response.');

    $this->service->getIdpPublicKeyPem();
});
test('get idp public key pem pads exponent with high bit set', function () {
    // A JWK exponent whose first decoded byte has the high bit set (e.g. 0xFF)
    // exercises the DER padding branch for the exponent (as opposed to the
    // modulus, which is already covered by the standard 65537 exponent case).
    $jwk = $this->jwk;
    $jwk['e'] = ssoClientServiceBase64UrlEncode("\xFF\x00\x01");

    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/.well-known/jwks.json' => Http::response(['keys' => [$jwk]], 200),
    ]);

    $pem = $this->service->getIdpPublicKeyPem();

    $this->assertStringContainsString('-----BEGIN PUBLIC KEY-----', $pem);
});
test('requests use default ssl verification when verify ssl is true', function () {
    config(['sso.verify_ssl' => true]);

    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/.well-known/jwks.json' => Http::response(['keys' => [$this->jwk]], 200),
    ]);

    $pem = $this->service->getIdpPublicKeyPem();

    $this->assertStringContainsString('-----BEGIN PUBLIC KEY-----', $pem);
    Http::assertSent(static fn($request): bool => $request->url() === SSO_CLIENT_SERVICE_IDP_URL . '/.well-known/jwks.json');
});
// -------------------------------------------------------------------------
// Helpers
// -------------------------------------------------------------------------
function primeJwksCache(Tests\TestCase $test): void
{
    Http::fake([
        SSO_CLIENT_SERVICE_IDP_URL . '/.well-known/jwks.json' => Http::response(['keys' => [$test->jwk]], 200),
    ]);
}
/**
 * @param Tests\TestCase $test
 * @param array<string, mixed> $claimOverrides
 * @param string|null|null $signingKeyPem
 * @param string|null|null $kid
 */
function ssoClientServiceMintToken(Tests\TestCase $test, array $claimOverrides = [], string|null $signingKeyPem = null, string|null $kid = null): string
{
    $now = time();

    $claims = array_merge([
        'iss' => SSO_CLIENT_SERVICE_IDP_URL,
        'aud' => CLIENT_ID,
        'sub' => 'user-123',
        'iat' => $now,
        'exp' => $now + 3600,
        'nonce' => 'nonce-1',
    ], $claimOverrides);

    $builder = new Builder(new JoseEncoder(), ChainedFormatter::default());

    $builder = $builder
        ->issuedBy((string) $claims['iss'])
        ->permittedFor((string) $claims['aud'])
        ->relatedTo((string) $claims['sub'])
        ->issuedAt((new DateTimeImmutable())->setTimestamp((int) $claims['iat']))
        ->expiresAt((new DateTimeImmutable())->setTimestamp((int) $claims['exp']));

    foreach (array_diff_key($claims, array_flip(['iss', 'aud', 'sub', 'iat', 'exp'])) as $name => $value) {
        if ($value !== null) {
            $builder = $builder->withClaim($name, $value);
        }
    }

    if ($kid !== null) {
        $builder = $builder->withHeader('kid', $kid);
    }

    $signer = new Sha256();
    $signingKey = InMemory::plainText($signingKeyPem ?? $test->privateKeyPem);

    return $builder->getToken($signer, $signingKey)->toString();
}
/**
 * Build an RSA keypair and a JWK document from the public key exactly as the
 * IDP publishes it (kty RSA, use sig).
 *
 * @param Tests\TestCase $test
 *
 * @return array{0: string, 1: string, 2: array<string, mixed>}
 */
function generateKeypairAndJwk(Tests\TestCase $test): array
{
    $resource = openssl_pkey_new([
        'private_key_bits' => 2048,
        'private_key_type' => OPENSSL_KEYTYPE_RSA,
    ]);
    if ($resource === false) {
        $test->fail('Unable to generate RSA keypair for test.');
    }

    openssl_pkey_export($resource, $privateKeyPem);

    $details = openssl_pkey_get_details($resource);
    if ($details === false) {
        $test->fail('Unable to read RSA key details for test.');
    }

    $publicKeyPem = $details['key'];

    $jwk = [
        'kty' => 'RSA',
        'use' => 'sig',
        'alg' => 'RS256',
        'n' => ssoClientServiceBase64UrlEncode($details['rsa']['n']),
        'e' => ssoClientServiceBase64UrlEncode($details['rsa']['e']),
    ];

    return [$privateKeyPem, $publicKeyPem, $jwk];
}
function ssoClientServiceBase64UrlEncode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}
test('key id of reads the kid from a jwt header, a numeric one included', function (array $header, string|null $expected) {
    $jwt = ssoClientServiceBase64UrlEncode((string) json_encode($header)) . '.payload.signature';

    expect(SsoClientService::keyIdOf($jwt))->toBe($expected);
})->with([
    'string kid' => [['alg' => 'RS256', 'kid' => 'abc'], 'abc'],
    'numeric kid' => [['alg' => 'RS256', 'kid' => 1], '1'],
    'no kid' => [['alg' => 'RS256'], null],
]);
