<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use App\Models\Tenant;
use Spatie\LaravelData\Data;

/**
 * A tenant as the feature flags overview lists it.
 */
final class FeatureFlagTenantData extends Data
{
    public function __construct(
        public string $id,
        /** The tenant's first domain; null when it has none. */
        public string|null $domain,
        public bool $suspended,
    ) {}

    public static function fromModel(Tenant $tenant): self
    {
        return new self(
            id: $tenant->tenantId(),
            domain: self::firstDomain($tenant),
            suspended: $tenant->isSuspended(),
        );
    }

    private static function firstDomain(Tenant $tenant): string|null
    {
        $domain = $tenant->domains->first()?->getAttribute('domain');

        return is_string($domain) ? $domain : null;
    }
}
