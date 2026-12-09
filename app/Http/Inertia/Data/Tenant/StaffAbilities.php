<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\User;
use Spatie\LaravelData\Data;

/**
 * What the user may do with staff members, decided here so the pages only show what the routes will allow. Adding and
 * importing need `create staff`, changing one needs `access staff`, and deleting one needs `delete staff`.
 */
final class StaffAbilities extends Data
{
    public function __construct(
        public bool $create,
        public bool $manage,
        public bool $delete,
    ) {}

    public static function for(User $user): self
    {
        return new self(
            create: $user->can(PermissionKey::CreateStaff->value),
            manage: $user->can(PermissionKey::AccessStaff->value),
            delete: $user->can(PermissionKey::DeleteStaff->value),
        );
    }
}
