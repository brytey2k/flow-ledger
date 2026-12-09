<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * The props of Landlord/Tenants/Users/Roles.
 */
final class TenantUserRolesProps extends Data
{
    /**
     * @param LandlordTenantData $tenant
     * @param TenantUserData $user
     * @param list<TenantRoleData> $roles every role of the tenant, by name
     * @param list<int> $selectedRoleIds the roles the user has
     */
    public function __construct(
        public LandlordTenantData $tenant,
        public TenantUserData $user,
        public array $roles,
        public array $selectedRoleIds,
    ) {}
}
