<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\CashCount;
use App\Models\Tenant\User;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A cash count as its list and its result page show it. The sums are formatted as the Blade pages formatted them
 * (number_format to two places, no currency symbol), so they read the same in every language.
 */
final class CashCountData extends Data
{
    public function __construct(
        public int $id,
        public CarbonImmutable $countedAt,
        /** The name of whoever counted, or null when that user is gone. */
        public string|null $countedByName,
        /** The cash counted: "1,250.00". */
        public string $countedTotal,
        /** What the cashbook said the cash should be when it was counted. */
        public string $balanceAtCount,
        /** Whether the count matched the cashbook: equal, surplus or deficit. */
        public string $status,
        /** How far the count was off, without its sign: "150.00". */
        public string $difference,
        public string|null $notes,
    ) {}

    public static function fromModel(CashCount $cashCount): self
    {
        /** @var User|null $countedBy null once the user who counted is gone */
        $countedBy = $cashCount->countedBy;

        return new self(
            id: $cashCount->id,
            countedAt: $cashCount->counted_at->toImmutable(),
            countedByName: $countedBy?->name,
            countedTotal: number_format((float) $cashCount->counted_total, 2),
            balanceAtCount: number_format((float) $cashCount->cashbook_balance_at_count, 2),
            status: $cashCount->status(),
            difference: number_format(abs((float) $cashCount->difference), 2),
            notes: $cashCount->notes,
        );
    }
}
