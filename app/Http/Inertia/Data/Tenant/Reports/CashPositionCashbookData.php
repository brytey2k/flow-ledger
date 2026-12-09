<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use Spatie\LaravelData\Data;

/**
 * One cashbook's card on the Cash Position report. Sums are formatted as number_format() does.
 */
final class CashPositionCashbookData extends Data
{
    public function __construct(
        public int $id,
        public string|null $branchName,
        public string $currencyCode,
        public string $currencySymbol,
        public string $currentBalance,
        public string $approvedAwaitingRelease,
        public string $availableUncommittedCash,
        /** Whether approved payments exceed the balance, leaving less than nothing free. */
        public bool $isOverCommitted,
        public string $periodReceipts,
        public string $periodPayments,
        public int $entryCount,
        /** The branch's cashbook, filtered to the report's period; null when the branch is gone. */
        public string|null $entriesUrl,
    ) {}
}
