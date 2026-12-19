<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use Lcobucci\JWT\Token\Plain;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * On the central domain, picks the organisation another app's request is for from its IAM token: the one linked to the
 * IAM tenant in the token's `<this product>|<IAM tenant>` audience. The token is only read here, to choose the
 * organisation; AuthenticateEaziHrClient then verifies it against that organisation, so a forged token can choose an
 * organisation but not get past it.
 */
class InitializeTenancyByIamClientToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->tenantFor($request->bearerToken() ?? '');
        if ($tenant === null) {
            return response()->json(['message' => 'A valid IAM client-credentials token for this organisation is required.'], 401)
                ->header('WWW-Authenticate', 'Bearer');
        }
        tenancy()->initialize($tenant);

        /** @var Response $response */
        $response = $next($request);

        return $response;
    }

    private function tenantFor(string $rawToken): Tenant|null
    {
        $product = config()->string('sso.product_slug');
        if ($rawToken === '' || strlen($rawToken) > 16384 || $product === '') {
            return null;
        }
        try {
            $configuration = Configuration::forAsymmetricSigner(new Sha256(), InMemory::plainText('read-only'), InMemory::plainText('read-only'));
            $token = $configuration->parser()->parse($rawToken);
        } catch (Throwable) {
            return null;
        }
        if (! $token instanceof Plain) {
            return null;
        }

        $audiences = $token->claims()->get('aud');
        $idpTenantIds = [];
        foreach (is_array($audiences) ? $audiences : [] as $audience) {
            if (is_string($audience) && str_starts_with($audience, $product . '|') && strlen($audience) > strlen($product) + 1) {
                $idpTenantIds[] = substr($audience, strlen($product) + 1);
            }
        }
        if (count($idpTenantIds) !== 1) {
            return null;
        }

        return Tenant::query()->where('idp_tenant_id', $idpTenantIds[0])->first();
    }
}
