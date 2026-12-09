<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use Spatie\LaravelData\Data;

/**
 * One month's disbursed spend on the Spend Trend report.
 */
final class SpendTrendMonthData extends Data
{
    public function __construct(
        /** The month's short name ("Jan"). */
        public string $monthLabel,
        public int $count,
        /** Formatted as number_format() does. */
        public string $total,
        /** The total as a number, rounded to two places, for the chart. */
        public float $chartTotal,
        /** The month's total as a whole percentage of the busiest month's. */
        public int $barPercent,
        /** The Disbursement Register for the month. */
        public string $drillUrl,
    ) {}
}
