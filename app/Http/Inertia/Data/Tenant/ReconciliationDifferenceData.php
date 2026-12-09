<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * One thing flow-ledger and Business disagree on. What it is about is the first of: a cash movement, a Business account,
 * a journal flow-ledger holds, or a journal only Business holds; with none of them it is about all posted journals.
 */
final class ReconciliationDifferenceData extends Data
{
    public function __construct(
        /** The kind of difference, a key under accounting.reconciliation.types. */
        public string $type,
        public CarbonImmutable|null $date,
        /** The cash movement it concerns, if it still exists. */
        public string|null $entryDescription,
        public string|null $entryReference,
        /** The branch whose cashbook holds that movement. */
        public int|null $entryBranchId,
        public string|null $account,
        /** Business's id for the journal; the page links to it in the postings list when flow-ledger holds it. */
        public string|null $externalId,
        public bool $hasPosting,
        /** Each side's amount with its currency, "GHS 1,234.50", or "—" where that side has none. */
        public string $flowLedgerAmount,
        public string $businessAmount,
    ) {}
}
