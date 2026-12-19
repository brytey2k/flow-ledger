<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\IamClientTokenVerifier;
use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a request through only from Eazi HR, for an organisation that takes its staff from Eazi HR: a token IAM issued
 * to the configured Eazi HR client for this organisation (401 otherwise), and the sync switched on here (403).
 */
class AuthenticateEaziHrClient
{
    public function __construct(
        private readonly IamClientTokenVerifier $verifier,
        private readonly SettingsService $settings,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = tenant();
        if (! $tenant instanceof Tenant) {
            return $this->unauthorized();
        }

        try {
            $clientId = $this->verifier->verify($request->bearerToken() ?? '', $tenant);
        } catch (RuntimeException) {
            return $this->unauthorized();
        }

        $eaziHrClientId = config()->string('eazi-hr.client_id');
        if ($eaziHrClientId === '' || ! hash_equals($eaziHrClientId, $clientId)) {
            return response()->json(['message' => 'This client may not send staff records.'], 403);
        }
        if (! $this->settings->isEaziHrStaffSyncEnabled()) {
            return response()->json(['message' => 'This organisation does not take its staff from Eazi HR.'], 403);
        }

        /** @var Response $response */
        $response = $next($request);

        return $response;
    }

    private function unauthorized(): Response
    {
        return response()->json(['message' => 'A valid IAM client-credentials token for this organisation is required.'], 401)
            ->header('WWW-Authenticate', 'Bearer');
    }
}
