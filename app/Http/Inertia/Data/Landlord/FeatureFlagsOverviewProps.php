<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * The props of Landlord/FeatureFlags/Index.
 */
final class FeatureFlagsOverviewProps extends Data
{
    /**
     * @param list<FeatureFlagData> $flags every flag the bulk form offers
     * @param list<FeatureFlagTenantData> $tenants ordered by id
     */
    public function __construct(
        public array $flags,
        public array $tenants,
    ) {}
}
