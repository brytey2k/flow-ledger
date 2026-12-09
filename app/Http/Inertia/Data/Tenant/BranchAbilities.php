<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\User;
use Spatie\LaravelData\Data;

/**
 * What the user may do with branches, decided here so the page only shows what the routes will allow. Adding one
 * needs `create branch`; changing or deleting one needs only `access branches`; opening a branch's cashbook needs
 * `access cashbook`.
 */
final class BranchAbilities extends Data
{
    public function __construct(
        public bool $create,
        public bool $manage,
        public bool $accessCashbook,
    ) {}

    public static function for(User $user): self
    {
        return new self(
            create: $user->can(PermissionKey::CreateBranch->value),
            manage: $user->can(PermissionKey::AccessBranches->value),
            accessCashbook: $user->can(PermissionKey::AccessCashbook->value),
        );
    }
}
