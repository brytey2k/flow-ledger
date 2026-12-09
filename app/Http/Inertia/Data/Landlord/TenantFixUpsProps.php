<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * The props of Landlord/Tenants/FixUps.
 */
final class TenantFixUpsProps extends Data
{
    /**
     * @param LandlordTenantData $tenant
     * @param list<FixUpData> $fixUps
     */
    public function __construct(
        public LandlordTenantData $tenant,
        public array $fixUps,
    ) {}
}
