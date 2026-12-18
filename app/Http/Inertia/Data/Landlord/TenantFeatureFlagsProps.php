<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * The props of Landlord/Tenants/FeatureFlags.
 */
final class TenantFeatureFlagsProps extends Data
{
    /**
     * @param LandlordTenantData $tenant
     * @param list<FeatureFlagData> $flags every flag, with whether it is on for the tenant
     * @param TenantBillingData $billing
     */
    public function __construct(
        public LandlordTenantData $tenant,
        public array $flags,
        public TenantBillingData $billing,
    ) {}
}
