<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use App\Http\Inertia\Data\PermissionGroupData;
use Spatie\LaravelData\Data;

/**
 * The props of Landlord/Tenants/Roles/Permissions.
 */
final class TenantRolePermissionsProps extends Data
{
    /**
     * @param LandlordTenantData $tenant
     * @param TenantRoleData $role
     * @param list<PermissionGroupData> $permissionGroups every permission of the tenant, by category
     * @param list<int> $selectedPermissionIds the permissions the role has
     */
    public function __construct(
        public LandlordTenantData $tenant,
        public TenantRoleData $role,
        public array $permissionGroups,
        public array $selectedPermissionIds,
    ) {}
}
