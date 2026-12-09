<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\User;
use Spatie\LaravelData\Data;

/**
 * What the user may do with a branch's cash counts, decided here so the pages only offer what the routes will allow.
 */
final class CashCountAbilities extends Data
{
    public function __construct(
        public bool $create,
        public bool $view,
        public bool $delete,
    ) {}

    public static function for(User $user): self
    {
        return new self(
            create: $user->can(PermissionKey::CreateCashCount->value),
            view: $user->can(PermissionKey::AccessCashCount->value),
            delete: $user->can(PermissionKey::DeleteCashCount->value),
        );
    }
}
