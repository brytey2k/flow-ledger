<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\User;
use Spatie\LaravelData\Data;

/**
 * What the user may do with positions, decided here so the page only shows what the routes will allow. Adding and
 * importing need `create position`, changing one `access positions`, and deleting one `delete position`.
 */
final class PositionAbilities extends Data
{
    public function __construct(
        public bool $create,
        public bool $manage,
        public bool $delete,
    ) {}

    public static function for(User $user): self
    {
        return new self(
            create: $user->can(PermissionKey::CreatePosition->value),
            manage: $user->can(PermissionKey::AccessPositions->value),
            delete: $user->can(PermissionKey::DeletePosition->value),
        );
    }
}
