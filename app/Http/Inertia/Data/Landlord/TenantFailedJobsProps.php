<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * The props of Landlord/Tenants/FailedJobs.
 */
final class TenantFailedJobsProps extends Data
{
    /**
     * @param LandlordTenantData $tenant
     * @param list<FailedJobData> $jobs
     */
    public function __construct(
        public LandlordTenantData $tenant,
        public array $jobs,
    ) {}
}
