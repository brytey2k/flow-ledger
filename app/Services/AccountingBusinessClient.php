<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tenant\LedgerPosting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Calls Business's External Journal API for the current tenant with an IAM client-credentials token scoped to
 * the tenant's Business organisation. A rejected token is replaced once and the request repeated.
 *
 * @phpstan-import-type Destination from LedgerPosting
 */
class AccountingBusinessClient
{
    public function __construct(
        private readonly AccountingTenantResource $resource,
    ) {}

    /**
     * Business's central address every tenant's journals are sent to; null when it is not configured, and for the
     * demo organisation, whose made-up IAM identity must never reach Business.
     */
    public function businessUrl(): string|null
    {
        if (tenant('is_demo') === true) {
            return null;
        }
        $url = config()->string('accounting-integration.business_url', '');

        return $url !== '' && filter_var($url, FILTER_VALIDATE_URL) !== false ? rtrim($url, '/') : null;
    }

    /**
     * @param Destination $destination
     * @param string $method
     * @param string $path
     * @param array<string, mixed> $data
     */
    public function request(array $destination, string $method, string $path, array $data = []): Response
    {
        // The IAM token only ever goes to Business's configured address, never one frozen with a posting.
        $businessUrl = $this->businessUrl();
        if ($businessUrl === null || rtrim($destination['base_url'], '/') !== $businessUrl) {
            throw new RuntimeException('The Business destination is not the configured Business address.');
        }
        $url = $businessUrl . $path;
        $options = [$method === 'GET' ? 'query' : 'json' => $data];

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

    /** @param Destination $destination */
    private function token(array $destination): string
    {
        $resource = $this->resource->current();
        if ($resource === null || $destination['resource'] !== $resource) {
            throw new RuntimeException("The Business destination does not match this organisation's IAM identity.");
        }

        $clientId = config()->string('accounting-integration.client_id', '');
        $tokenUrl = config()->string('accounting-integration.token_url', '');
        $secret = config()->string('accounting-integration.client_secret', '');
        if ($destination['client_id'] !== $clientId) {
            throw new RuntimeException('The configured IAM client differs from the one this journal was frozen for.');
        }
        if ($clientId === '' || $tokenUrl === '' || $secret === '') {
            throw new RuntimeException('The IAM client credentials for the accounting integration are not configured.');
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
                'scope' => config()->string('accounting-integration.scope', ''),
            ]);

        $token = $response->json('access_token');
        $type = $response->json('token_type');
        if (! $response->successful() || ! is_string($token) || $token === '' || ! is_string($type) || strtolower($type) !== 'bearer') {
            throw new RuntimeException('IAM did not issue a bearer token for the Business organisation.');
        }

        $expires = $response->json('expires_in');
        if (is_int($expires) && $expires > 60) {
            Cache::put($key, $token, now()->addSeconds($expires - 60));
        }

        return $token;
    }

    /** @param Destination $destination */
    private function cacheKey(array $destination): string
    {
        return 'accounting.m2m.' . hash('sha256', json_encode([
            tenant('id'),
            $destination['resource'],
            $destination['client_id'],
            config('accounting-integration.token_url'),
            config('accounting-integration.scope'),
            hash('sha256', config()->string('accounting-integration.client_secret', '')),
        ], JSON_THROW_ON_ERROR));
    }
}
