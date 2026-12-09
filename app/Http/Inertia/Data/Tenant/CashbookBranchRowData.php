<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Branch;
use Spatie\LaravelData\Data;

/**
 * A branch on the cashbook branch list, with its cash balance.
 */
final class CashbookBranchRowData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $levelName,
        /** The cashbook's balance without its symbol ("15,450.00"); null when the branch has no cashbook yet. */
        public string|null $balance,
        public string|null $currencySymbol,
        /** Whether the balance is below zero, which the list shows in red. */
        public bool $isOverdrawn,
    ) {}

    public static function fromModel(Branch $branch): self
    {
        $cashbook = $branch->cashbook;

        return new self(
            id: $branch->id,
            name: $branch->name,
            levelName: $branch->level->name,
            balance: $cashbook ? number_format((float) $cashbook->balance, 2) : null,
            currencySymbol: $cashbook?->currency->symbol,
            isOverdrawn: $cashbook !== null && (float) $cashbook->balance < 0,
        );
    }
}
