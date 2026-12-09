<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\User;
use Spatie\LaravelData\Data;

/**
 * What the user may do with levels, decided here so the page only shows what the routes will allow. The routes still
 * check every request: adding needs `create level`, and changing or deleting one needs only `access levels`.
 */
final class LevelAbilities extends Data
{
    public function __construct(
        public bool $create,
        public bool $manage,
    ) {}

    public static function for(User $user): self
    {
        return new self(
            create: $user->can(PermissionKey::CreateLevel->value),
            manage: $user->can(PermissionKey::AccessLevels->value),
        );
    }
}
