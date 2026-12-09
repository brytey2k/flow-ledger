<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\PermissionGroupData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Roles/Permissions.
 */
final class RolePermissionsProps extends Data
{
    /**
     * @param RoleData $role
     * @param list<PermissionGroupData> $permissionGroups the permissions the user may grant, plus those the role has
     * @param list<int> $selectedPermissionIds the permissions the role has
     */
    public function __construct(
        public RoleData $role,
        public array $permissionGroups,
        public array $selectedPermissionIds,
    ) {}
}
