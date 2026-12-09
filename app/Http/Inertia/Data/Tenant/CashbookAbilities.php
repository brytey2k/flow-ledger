<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\User;
use Spatie\LaravelData\Data;

/**
 * What the user may do from a branch's cashbook, decided here so the page only offers what the routes will allow.
 */
final class CashbookAbilities extends Data
{
    public function __construct(
        /** See the branch's cash count history. */
        public bool $viewCashCounts,
        /** Count the branch's cash. */
        public bool $countCash,
        /** Download the entries as CSV. */
        public bool $export,
        /** Record a manual receipt. */
        public bool $addReceipt,
        /** Delete a manual receipt. */
        public bool $deleteReceipt,
    ) {}

    public static function for(User $user): self
    {
        return new self(
            viewCashCounts: $user->can(PermissionKey::AccessCashCount->value),
            countCash: $user->can(PermissionKey::CreateCashCount->value),
            export: $user->can(PermissionKey::AccessCashbook->value),
            addReceipt: $user->can(PermissionKey::CreateCashbookEntry->value),
            deleteReceipt: $user->can(PermissionKey::DeleteCashbookEntry->value),
        );
    }
}
