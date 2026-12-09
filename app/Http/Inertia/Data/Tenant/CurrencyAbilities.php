<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\User;
use Spatie\LaravelData\Data;

/**
 * What the user may do with currencies, decided here so the pages only show what the routes will allow.
 */
final class CurrencyAbilities extends Data
{
    public function __construct(
        public bool $create,
        /** Opening and saving a currency's edit form: `access currencies`. */
        public bool $edit,
        public bool $delete,
        /** Opening a currency's denominations. */
        public bool $manageDenominations,
    ) {}

    public static function for(User $user): self
    {
        return new self(
            create: $user->can(PermissionKey::CreateCurrency->value),
            edit: $user->can(PermissionKey::AccessCurrencies->value),
            delete: $user->can(PermissionKey::DeleteCurrency->value),
            manageDenominations: $user->can(PermissionKey::ManageCurrencyDenominations->value),
        );
    }
}
