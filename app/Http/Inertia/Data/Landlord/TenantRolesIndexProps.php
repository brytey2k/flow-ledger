<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * The props of Landlord/Tenants/Roles/Index.
 */
final class TenantRolesIndexProps extends Data
{
    /**
     * @param LandlordTenantData $tenant
     * @param list<TenantRoleData> $roles by name, with their user and permission counts
     * @param string|null $query the search the list is filtered by
     */
    public function __construct(
        public LandlordTenantData $tenant,
        public array $roles,
        public string|null $query,
    ) {}
}
