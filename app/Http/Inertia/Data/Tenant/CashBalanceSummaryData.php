<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The counts in the tiles at the top of the cash balance thresholds page.
 */
final class CashBalanceSummaryData extends Data
{
    public function __construct(
        /** Branches that have an alert rule. */
        public int $configured,
        public int $totalBranches,
        /** Rules whose alerts are switched on. */
        public int $active,
        public int $withCashbook,
        /** Branches still without a rule. */
        public int $pending,
    ) {}
}
