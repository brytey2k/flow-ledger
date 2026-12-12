<?php

declare(strict_types=1);

namespace App\Services;

use App\Features\EaziHrIntegration;
use App\Models\Tenant;
use Laravel\Pennant\Feature;

/**
 * Whether the current tenant works with eazi-hr: a landlord must have offered the integration, and the tenant must
 * have switched it on and named eazi-hr's IAM client. Payroll deduction requests also need the tenant's eazi-hr
 * address and its IAM identity.
 *
 * @phpstan-type EaziHrDestination array{base_url: string, resource: string, client_id: string}
 */
class EaziHrIntegrationService
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly EaziHrEndpointGuard $guard,
    ) {}

    /** Whether this tenant is offered the integration at all, so its screens are shown. */
    public function isOffered(): bool
    {
        $tenant = tenant();

        return $tenant instanceof Tenant && Feature::for($tenant)->active(EaziHrIntegration::class);
    }

    /** Whether eazi-hr may write to this tenant and be asked to recover advances. */
    public function isActive(): bool
    {
        return $this->isOffered() && $this->settings->getEaziHrIntegrationSettings()['enabled'];
    }

    /** Whether an authenticated IAM client is the one this tenant trusts as eazi-hr. */
    public function acceptsClient(string $clientId): bool
    {
        $configured = $this->settings->getEaziHrIntegrationSettings()['client_id'];

        return $this->isActive() && $configured !== null && hash_equals($configured, $clientId);
    }

    /**
     * The IAM resource naming this tenant's eazi-hr organisation, "eazi-hr|{idp_tenant_id}"; null until the tenant is
     * linked to IAM.
     */
    public function resource(): string|null
    {
        $product = config()->string('eazi-hr.product_slug', '');
        $tenantId = tenant('idp_tenant_id');

        if ((! is_string($tenantId) && ! is_int($tenantId)) || (string) $tenantId === ''
            || preg_match('/\A[^|\s]+\z/', $product) !== 1
            || preg_match('/\A[^|\s]+\z/', (string) $tenantId) !== 1) {
            return null;
        }

        return $product . '|' . $tenantId;
    }

    /**
     * Where this tenant's deduction requests go: its eazi-hr URL, its IAM resource and this app's IAM client. Null
     * until the integration is on, all three are set and the URL passes the endpoint guard.
     *
     * @return EaziHrDestination|null
     */
    public function destination(): array|null
    {
        if (! $this->isActive()) {
            return null;
        }

        $url = $this->settings->getEaziHrIntegrationSettings()['base_url'];
        $resource = $this->resource();
        $clientId = config()->string('eazi-hr.client_id', '');

        if ($url === null || $resource === null || $clientId === '' || ! $this->guard->isAllowed($url)) {
            return null;
        }

        return ['base_url' => rtrim($url, '/'), 'resource' => $resource, 'client_id' => $clientId];
    }
}
