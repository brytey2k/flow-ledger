<?php

declare(strict_types=1);

namespace App\Services;

use App\Features\AccountingIntegration;
use App\Models\Tenant;
use Laravel\Pennant\Feature;

/**
 * Whether the current tenant posts its cash movements to the Business general ledger: a landlord must have
 * offered the integration, the tenant must have switched it on, and the tenant must be linked to IAM, which
 * is how Business recognises which of its organisations a journal belongs to.
 */
class AccountingIntegrationService
{
    public function __construct(private readonly SettingsService $settings) {}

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
}
