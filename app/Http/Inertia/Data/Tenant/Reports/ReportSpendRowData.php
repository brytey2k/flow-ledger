<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use Spatie\LaravelData\Data;

/**
 * One group's row of a spend report (Expenditure Summary, Top Spenders): who or what spent, and how much.
 */
final class ReportSpendRowData extends Data
{
    public function __construct(
        public string $label,
        /** How many disbursed requests the group made. */
        public int $count,
        /** The group's spend, formatted as number_format() does ("1,234.50"). */
        public string $total,
        /** The group's share of the grand total, rounded to one place. */
        public float $percent,
        /** The breakdown page listing the group's requests. */
        public string $breakdownUrl,
    ) {}
}
