<?php

declare(strict_types=1);

namespace App\Services;

use App\Features\AccountingIntegration;
use App\Models\Tenant;
use App\Models\Tenant\LedgerPosting;
use Laravel\Pennant\Feature;

/**
 * Whether the current tenant posts its cash movements to the Business general ledger: a landlord must have
 * offered the integration, the tenant must have switched it on, and the tenant must be linked to IAM, which
 * is how Business recognises which of its organisations a journal belongs to.
 *
 * @phpstan-import-type Destination from LedgerPosting
 */
class AccountingIntegrationService
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly AccountingTenantResource $resource,
        private readonly AccountingEndpointGuard $guard,
    ) {}

    public function isActive(): bool
    {
        $tenant = tenant();

        return $tenant instanceof Tenant
            && $tenant->idp_tenant_id !== null
            && Feature::for($tenant)->active(AccountingIntegration::class)
            && $this->settings->getAccountingIntegrationSettings()['enabled'];
    }

    /**
     * Movements dated before the go-live day were already in the ledger as opening balances.
     *
     * @param string $date
     */
    public function postsMovementsDated(string $date): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        $liveFrom = $this->settings->getAccountingIntegrationSettings()['live_from'];

        return $liveFrom === null || $date >= $liveFrom;
    }

    /**
     * Where this tenant's journals go: its Business URL, its IAM resource and the IAM client. Null until all
     * three are set and the URL passes the endpoint guard.
     *
     * @return Destination|null
     */
    public function destination(): array|null
    {
        $url = $this->settings->getAccountingIntegrationSettings()['base_url'];
        $resource = $this->resource->current();
        $clientId = config()->string('accounting-integration.client_id', '');

        if ($url === null || $resource === null || $clientId === '' || ! $this->guard->isAllowed($url)) {
            return null;
        }

        return ['base_url' => rtrim($url, '/'), 'resource' => $resource, 'client_id' => $clientId];
    }
}
