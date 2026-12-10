<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tenant;
use DateTimeImmutable;
use Illuminate\Support\Facades\Cache;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use Lcobucci\JWT\Token\Plain;
use Lcobucci\JWT\Validation\Constraint\IssuedBy;
use Lcobucci\JWT\Validation\Constraint\PermittedFor;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Lcobucci\JWT\Validation\Constraint\StrictValidAt;
use Psr\Clock\ClockInterface;
use RuntimeException;
use Throwable;

/**
 * Checks an IAM client-credentials token sent by another app (eazi-hr) to this tenant, as Business's
 * IamClientTokenVerifier does: RS256 signed by IAM, issued by `sso.idp_url`, for "{this product}|{idp_tenant_id}",
 * with the client as both `sub` and `aud[0]`, a `jti`, and none of the claims a user's token carries.
 */
class EaziHrClientTokenVerifier
{
    public function __construct(private readonly SsoClientService $sso) {}

    /**
     * The client id the token was issued to.
     *
     * @param string $rawToken
     * @param Tenant $tenant
     *
     * @throws RuntimeException when the token is not a valid client token for this tenant
     */
    public function verify(string $rawToken, Tenant $tenant): string
    {
        if ($rawToken === '' || strlen($rawToken) > 16384 || ! is_scalar($tenant->idp_tenant_id) || (string) $tenant->idp_tenant_id === '') {
            throw new RuntimeException('Missing token or IAM tenant identity.');
        }

        $configuration = Configuration::forAsymmetricSigner(new Sha256(), InMemory::plainText('verify-only'), InMemory::plainText('verify-only'));
        $token = $configuration->parser()->parse($rawToken);
        if (! $token instanceof Plain || $token->headers()->get('alg') !== 'RS256') {
            throw new RuntimeException('An RS256 access token is required.');
        }

        $kid = $token->headers()->get('kid');
        if (! is_string($kid) || $kid === '' || strlen($kid) > 100) {
            throw new RuntimeException('Token key identity is missing.');
        }

        $issuer = config()->string('sso.idp_url', '');
        $product = config()->string('sso.product_slug', '');
        if ($issuer === '' || $product === '') {
            throw new RuntimeException('IAM issuer and product must be configured.');
        }

        $clock = new class implements ClockInterface {
            public function now(): DateTimeImmutable
            {
                return now()->toDateTimeImmutable();
            }
        };

        $configuration->validator()->assert(
            $token,
            new SignedWith(new Sha256(), InMemory::plainText($this->publicKey($kid))),
            new IssuedBy($issuer),
            new PermittedFor($product . '|' . $tenant->idp_tenant_id),
            new StrictValidAt($clock),
        );

        $clientId = $token->claims()->get('sub');
        $audiences = $token->claims()->get('aud');
        // IAM's machine tokens carry the client as sub and aud[0]; a user's token carries tenant and products claims
        // and must never authenticate an app.
        if (! is_string($clientId) || $clientId === '' || ! is_array($audiences)
            || ($audiences[0] ?? null) !== $clientId
            || $token->claims()->has('tenant_id') || $token->claims()->has('products')
            || ! $token->claims()->has('jti')) {
            throw new RuntimeException('A client-credentials access token is required.');
        }

        return $clientId;
    }

    /**
     * The token is only parsed, not verified, when its key id is looked up, so an unauthenticated caller can send any
     * id. A failed lookup is remembered briefly so those requests do not each cost a call to IAM.
     *
     * @param string $kid
     *
     * @return non-empty-string
     */
    private function publicKey(string $kid): string
    {
        $missing = 'eazi-hr:unknown-kid:' . hash('sha256', $kid);
        if (Cache::has($missing)) {
            throw new RuntimeException('IAM public key is unavailable.');
        }

        try {
            $publicKey = $this->sso->getIdpPublicKeyPem($kid);
        } catch (Throwable) {
            $publicKey = '';
        }

        if ($publicKey === '') {
            Cache::put($missing, true, config()->integer('eazi-hr.unknown_key_cache_seconds', 60));

            throw new RuntimeException('IAM public key is unavailable.');
        }

        return $publicKey;
    }
}
