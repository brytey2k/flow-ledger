<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * What a month's reconciliation found, when it ran to the end.
 */
final class ReconciliationReportData extends Data
{
    /**
     * @param list<ReconciliationCurrencyTotalData> $totals
     * @param int $correctedCount
     * @param int $unsentCount
     * @param list<ReconciliationAccountTotalData> $accounts
     * @param list<ReconciliationDifferenceData> $differences the differences kept, which may be fewer than found
     * @param int $differenceCount
     */
    public function __construct(
        public array $totals,
        /** Journals whose status was brought up to date from Business. */
        public int $correctedCount,
        /** Journals not sent to Business yet. */
        public int $unsentCount,
        public array $accounts,
        public array $differences,
        /** How many differences were found in all. */
        public int $differenceCount,
    ) {}
}
