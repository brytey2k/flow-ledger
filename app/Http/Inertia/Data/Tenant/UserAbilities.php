<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\User;
use Spatie\LaravelData\Data;

/**
 * What the user may do with users, decided here so the pages only show what the routes will allow.
 */
final class UserAbilities extends Data
{
    public function __construct(
        /** Adding users, inviting them and resending their invitations. */
        public bool $create,
        /** Opening and saving a user's edit form: `access users`. */
        public bool $edit,
        public bool $delete,
        /**
         * Choosing a user's direct permissions, requiring two-step verification of everyone and resetting someone's
         * two-step verification.
         */
        public bool $managePermissions,
    ) {}

    public static function for(User $user): self
    {
        return new self(
            create: $user->can(PermissionKey::CreateUser->value),
            edit: $user->can(PermissionKey::AccessUsers->value),
            delete: $user->can(PermissionKey::DeleteUser->value),
            managePermissions: $user->can(PermissionKey::ManageUserPermissions->value),
        );
    }
}
