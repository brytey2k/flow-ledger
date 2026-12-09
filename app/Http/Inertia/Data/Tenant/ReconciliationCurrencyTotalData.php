<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * One currency's row of a reconciliation's totals. Sums come formatted as number_format() writes them: "1,234.50".
 */
final class ReconciliationCurrencyTotalData extends Data
{
    public function __construct(
        public string $currency,
        public string $total,
        public int $journals,
        public string $businessTotal,
        public int $businessJournals,
        public string $postedTotal,
        public string $businessLedgerTotal,
        /** Whether Business's ledger holds the same posted total as flow-ledger. */
        public bool $ledgerAgrees,
    ) {}
}
