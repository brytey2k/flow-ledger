<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tenant;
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
 * Verifies an IAM client-credentials token another app sends for one organisation, as Business verifies the journals
 * apps send it: RS256 against IAM's key, IAM as issuer, unexpired, issued for `<this product>|<the organisation's IAM
 * tenant>`, and a machine token (the client as `sub` and first audience, a `jti`, and none of a user token's claims).
 */
class IamClientTokenVerifier
{
    public function __construct(private readonly SsoClientService $sso) {}

    /**
     * @param string $rawToken
     * @param Tenant $tenant
     *
     * @throws RuntimeException when the token is not one IAM issued to an app for this organisation
     *
     * @return non-empty-string the client the token was issued to
     */
    public function verify(string $rawToken, Tenant $tenant): string
    {
        $idpTenantId = $tenant->getAttribute('idp_tenant_id');
        if ($rawToken === '' || strlen($rawToken) > 16384 || ! is_scalar($idpTenantId) || (string) $idpTenantId === '') {
            throw new RuntimeException('Missing token or IAM tenant identity.');
        }

        $configuration = Configuration::forAsymmetricSigner(new Sha256(), InMemory::plainText('verify-only'), InMemory::plainText('verify-only'));
        try {
            $token = $configuration->parser()->parse($rawToken);
        } catch (Throwable $exception) {
            throw new RuntimeException('The token cannot be read.', previous: $exception);
        }
        if (! $token instanceof Plain || $token->headers()->get('alg') !== 'RS256') {
            throw new RuntimeException('An RS256 access token is required.');
        }
        $kid = $token->headers()->get('kid');
        if (! is_string($kid) || $kid === '' || strlen($kid) > 100) {
            throw new RuntimeException('Token key identity is missing.');
        }

        $issuer = rtrim(config()->string('sso.idp_url'), '/');
        $product = config()->string('sso.product_slug');
        if ($issuer === '' || $product === '') {
            throw new RuntimeException('IAM issuer and product must be configured.');
        }

        $clock = new class implements ClockInterface {
            public function now(): \DateTimeImmutable
            {
                return now()->toDateTimeImmutable();
            }
        };
        try {
            $configuration->validator()->assert(
                $token,
                new SignedWith(new Sha256(), InMemory::plainText($this->publicKey($kid))),
                new IssuedBy($issuer),
                new PermittedFor($product . '|' . $idpTenantId),
                new StrictValidAt($clock),
            );
        } catch (RuntimeException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new RuntimeException('The token is not valid for this organisation.', previous: $exception);
        }

        $clientId = $token->claims()->get('sub');
        $audiences = $token->claims()->get('aud');
        // IAM's machine tokens carry the client as sub and first audience. A user's token carries tenant and products
        // claims and must never stand in for an app.
        if (! is_string($clientId) || $clientId === '' || ! is_array($audiences) || ($audiences[0] ?? null) !== $clientId
            || $token->claims()->has('tenant_id') || $token->claims()->has('products') || ! $token->claims()->has('jti')) {
            throw new RuntimeException('A client-credentials access token is required.');
        }

        return $clientId;
    }

    /**
     * The token is only parsed, not verified, when its key id is looked up, so an unauthenticated caller can send any
     * id. A failed lookup is remembered briefly so those requests do not each cost a call to IAM.
     *
     * @param non-empty-string $kid
     *
     * @return non-empty-string
     */
    private function publicKey(string $kid): string
    {
        $missing = 'iam-client-token:unknown-kid:' . hash('sha256', $kid);
        if (Cache::has($missing)) {
            throw new RuntimeException('IAM public key is unavailable.');
        }

        try {
            $publicKey = $this->sso->getIdpPublicKeyPem($kid);
        } catch (Throwable) {
            $publicKey = '';
        }
        if ($publicKey === '') {
            Cache::put($missing, true, config()->integer('eazi-hr.unknown_key_cache_seconds'));

            throw new RuntimeException('IAM public key is unavailable.');
        }

        return $publicKey;
    }
}
