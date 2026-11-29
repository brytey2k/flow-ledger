<?php

declare(strict_types=1);

namespace App\Services;

use App\Features\AccountingIntegration;
use App\Models\Tenant;
use App\Models\Tenant\LedgerPosting;
use Laravel\Pennant\Feature;

/**
 * Whether the current tenant posts its cash movements to the Business general ledger: the tenant must have
 * switched the integration on (it starts off), a landlord must not have withdrawn it, and the tenant must be
 * linked to IAM, which is how Business recognises which of its organisations a journal belongs to.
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
        return $this->isOffered()
            && tenant('idp_tenant_id') !== null
            && $this->settings->getAccountingIntegrationSettings()['enabled'];
    }

    /**
     * Whether accounting work has a queue worker to run on. Without one it is left to the scheduled commands,
     * so no request ever waits on Business.
     */
    public function hasQueueWorker(): bool
    {
        $connection = config()->string('accounting-integration.queue_connection');

        return in_array(config("queue.connections.{$connection}.driver"), ['database', 'redis', 'beanstalkd', 'sqs'], true);
    }

    /** Whether this tenant is offered the integration at all, so its screens are shown. A landlord can withdraw it. */
    public function isOffered(): bool
    {
        $tenant = tenant();

        return $tenant instanceof Tenant && Feature::for($tenant)->active(AccountingIntegration::class);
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
