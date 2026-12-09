<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\User;
use Spatie\LaravelData\Data;

/**
 * What the user may do with roles, decided here so the pages only show what the routes will allow.
 */
final class RoleAbilities extends Data
{
    public function __construct(
        public bool $create,
        /** Opening and saving a role's edit form: `access roles`. */
        public bool $edit,
        public bool $delete,
        /** Choosing a role's permissions. */
        public bool $managePermissions,
        /**
         * Cloning a role, which needs both `create role` and `manage role permissions`. The index also only offers it
         * for the roles whose permissions the user could have granted outright.
         */
        public bool $clone,
    ) {}

    public static function for(User $user): self
    {
        return new self(
            create: $user->can(PermissionKey::CreateRole->value),
            edit: $user->can(PermissionKey::AccessRoles->value),
            delete: $user->can(PermissionKey::DeleteRole->value),
            managePermissions: $user->can(PermissionKey::ManageRolePermissions->value),
            clone: $user->can(PermissionKey::CreateRole->value) && $user->can(PermissionKey::ManageRolePermissions->value),
        );
    }
}
