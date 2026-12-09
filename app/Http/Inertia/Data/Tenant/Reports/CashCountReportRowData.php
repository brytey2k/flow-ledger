<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use App\Models\Tenant\Branch;
use App\Models\Tenant\Cashbook;
use App\Models\Tenant\CashCount;
use App\Models\Tenant\Currency;
use App\Models\Tenant\User;
use Spatie\LaravelData\Data;

/**
 * A physical cash count on the Cash Count report. Sums are formatted as number_format() does.
 */
final class CashCountReportRowData extends Data
{
    public function __construct(
        public int $id,
        public string|null $branchName,
        public string|null $currencyCode,
        /** "09 Dec 2026, 14:30" */
        public string $countedAt,
        public string|null $countedBy,
        public string $currencySymbol,
        public string $bookBalance,
        public string $countedTotal,
        /** Counted less book, with a "+" when it is a surplus. */
        public string $difference,
        /** -1, 0 or 1: a deficit, a match (within a cent) or a surplus. */
        public int $differenceSign,
        /** surplus, deficit or equal */
        public string $status,
        /** The count's own page; null when its branch is gone. */
        public string|null $showUrl,
    ) {}

    public static function fromModel(CashCount $count): self
    {
        $difference = (float) $count->difference;
        /** @var Cashbook|null $cashbook soft-deleted relations load as null */
        $cashbook = $count->cashbook;
        /** @var Branch|null $branch */
        $branch = $cashbook?->branch;
        /** @var Currency|null $currency */
        $currency = $cashbook?->currency;
        /** @var User|null $countedBy */
        $countedBy = $count->countedBy;

        return new self(
            id: $count->id,
            branchName: $branch?->name,
            currencyCode: $currency?->short_name,
            countedAt: $count->counted_at->translatedFormat('d M Y, H:i'),
            countedBy: $countedBy?->name,
            currencySymbol: $currency->symbol ?? '',
            bookBalance: number_format((float) $count->cashbook_balance_at_count, 2),
            countedTotal: number_format((float) $count->counted_total, 2),
            difference: ($difference > 0.01 ? '+' : '') . number_format($difference, 2),
            differenceSign: $difference > 0.01 ? 1 : ($difference < -0.01 ? -1 : 0),
            status: $count->status(),
            showUrl: $branch !== null ? route('cash-count.show', [$branch, $count]) : null,
        );
    }
}
