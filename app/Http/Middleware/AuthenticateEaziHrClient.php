<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\EaziHrClientTokenVerifier;
use App\Services\EaziHrIntegrationService;
use Closure;
use Illuminate\Http\Request;
use LogicException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Lets eazi-hr's IAM client in: a valid client-credentials token for this tenant (else 401), from the client the
 * tenant named, with the integration offered and switched on (else 403).
 */
class AuthenticateEaziHrClient
{
    public function __construct(
        private readonly EaziHrClientTokenVerifier $tokens,
        private readonly EaziHrIntegrationService $integration,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = tenant();
        if (! $tenant instanceof Tenant) {
            return $this->unauthenticated();
        }

        try {
            $clientId = $this->tokens->verify($request->bearerToken() ?? '', $tenant);
        } catch (Throwable) {
            return $this->unauthenticated();
        }

        if (! $this->integration->acceptsClient($clientId)) {
            return response()->json(['message' => 'This client is not authorized for the eazi-hr integration.'], 403);
        }

        $request->attributes->set('eazi_hr_client_id', $clientId);

        $response = $next($request);
        if (! $response instanceof Response) {
            throw new LogicException('The middleware response is invalid.');
        }

        return $response;
    }

    private function unauthenticated(): Response
    {
        return response()->json(['message' => 'A valid IAM client-credentials token for this tenant is required.'], 401)
            ->header('WWW-Authenticate', 'Bearer');
    }
}
