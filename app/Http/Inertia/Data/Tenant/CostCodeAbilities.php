<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\User;
use Spatie\LaravelData\Data;

/**
 * What the user may do with cost codes, decided here so the page only shows what the routes will allow. Adding and
 * importing need `create cost code`, changing one `access cost codes`, and deleting one `delete cost code`.
 */
final class CostCodeAbilities extends Data
{
    public function __construct(
        public bool $create,
        public bool $manage,
        public bool $delete,
    ) {}

    public static function for(User $user): self
    {
        return new self(
            create: $user->can(PermissionKey::CreateCostCode->value),
            manage: $user->can(PermissionKey::AccessCostCodes->value),
            delete: $user->can(PermissionKey::DeleteCostCode->value),
        );
    }
}
