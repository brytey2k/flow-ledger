<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\PermissionGroupData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Users/Permissions.
 */
final class UserPermissionsProps extends Data
{
    /**
     * @param UserData $user
     * @param list<PermissionGroupData> $permissionGroups the permissions the acting user may grant, plus those the user has directly
     * @param list<int> $selectedPermissionIds the permissions the user has directly
     */
    public function __construct(
        public UserData $user,
        public array $permissionGroups,
        public array $selectedPermissionIds,
    ) {}
}
