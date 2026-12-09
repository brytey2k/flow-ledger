<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use App\Http\Inertia\Data\PermissionGroupData;
use Spatie\LaravelData\Data;

/**
 * The props of Landlord/Tenants/Users/Permissions.
 */
final class TenantUserPermissionsProps extends Data
{
    /**
     * @param LandlordTenantData $tenant
     * @param TenantUserData $user
     * @param list<PermissionGroupData> $permissionGroups every permission of the tenant, by category
     * @param list<int> $selectedPermissionIds the permissions the user is given directly
     */
    public function __construct(
        public LandlordTenantData $tenant,
        public TenantUserData $user,
        public array $permissionGroups,
        public array $selectedPermissionIds,
    ) {}
}
