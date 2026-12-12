<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Calls eazi-hr's flow-ledger API for the current tenant with an IAM client-credentials token scoped to the tenant's
 * eazi-hr organisation ("eazi-hr|{idp_tenant_id}"). A rejected token is replaced once and the request repeated.
 *
 * @phpstan-import-type EaziHrDestination from EaziHrIntegrationService
 */
class EaziHrClient
{
    public function __construct(
        private readonly EaziHrIntegrationService $integration,
        private readonly EaziHrEndpointGuard $guard,
    ) {}

    /**
     * @param EaziHrDestination $destination
     * @param string $method
     * @param string $path
     * @param array<string, mixed> $data
     */
    public function request(array $destination, string $method, string $path, array $data = []): Response
    {
        $this->guard->assertAllowed($destination['base_url']);
        $url = rtrim($destination['base_url'], '/') . $path;
        $options = $method === 'GET' ? ($data === [] ? [] : ['query' => $data]) : ['json' => $data];

        $response = $this->client($this->token($destination))->send($method, $url, $options);
        if ($response->status() === 401) {
            Cache::forget($this->cacheKey($destination));
            $response = $this->client($this->token($destination))->send($method, $url, $options);
        }

        return $response;
    }

    private function client(string $token): PendingRequest
    {
        return Http::withToken($token)->acceptJson()->connectTimeout(5)->timeout(20)->withOptions(['allow_redirects' => false]);
    }

    /** @param EaziHrDestination $destination */
    private function token(array $destination): string
    {
        $resource = $this->integration->resource();
        if ($resource === null || $destination['resource'] !== $resource) {
            throw new RuntimeException("The eazi-hr destination does not match this organisation's IAM identity.");
        }

        $clientId = config()->string('eazi-hr.client_id', '');
        $tokenUrl = config()->string('eazi-hr.token_url', '');
        $secret = config()->string('eazi-hr.client_secret', '');
        if ($destination['client_id'] !== $clientId) {
            throw new RuntimeException('The configured IAM client differs from the one this request was addressed with.');
        }
        if ($clientId === '' || $tokenUrl === '' || $secret === '') {
            throw new RuntimeException('The IAM client credentials for the eazi-hr integration are not configured.');
        }

        $key = $this->cacheKey($destination);
        $cached = Cache::get($key);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $response = Http::asForm()->acceptJson()->connectTimeout(5)->timeout(15)->withOptions(['allow_redirects' => false])
            ->post($tokenUrl, [
                'grant_type' => 'client_credentials',
                'client_id' => $clientId,
                'client_secret' => $secret,
                'resource' => $resource,
                'scope' => config()->string('eazi-hr.scope', ''),
            ]);

        $token = $response->json('access_token');
        $type = $response->json('token_type');
        if (! $response->successful() || ! is_string($token) || $token === '' || ! is_string($type) || strtolower($type) !== 'bearer') {
            throw new RuntimeException('IAM did not issue a bearer token for the eazi-hr organisation.');
        }

        $expires = $response->json('expires_in');
        if (is_int($expires) && $expires > 60) {
            Cache::put($key, $token, now()->addSeconds($expires - 60));
        }

        return $token;
    }

    /** @param EaziHrDestination $destination */
    private function cacheKey(array $destination): string
    {
        return 'eazi-hr.m2m.' . hash('sha256', json_encode([
            tenant('id'),
            $destination['resource'],
            $destination['client_id'],
            config('eazi-hr.token_url'),
            config('eazi-hr.scope'),
            hash('sha256', config()->string('eazi-hr.client_secret', '')),
        ], JSON_THROW_ON_ERROR));
    }
}
