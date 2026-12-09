<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\LedgerPostingKind;
use App\Enums\Tenant\LedgerPostingStatus;
use App\Models\Tenant\LedgerPosting;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A journal owed to Business, as the Ledger Postings list shows it.
 */
final class LedgerPostingData extends Data
{
    public function __construct(
        public int $id,
        /** The day the cash moved. */
        public CarbonImmutable $date,
        public string $description,
        public string|null $reference,
        /** Whether it undoes an earlier journal; the list says so in place of the reference. */
        public bool $isReversal,
        /** What the journal moves with its currency, "GHS 1,234.50"; null while it could not be prepared. */
        public string|null $amount,
        public LedgerPostingStatus $status,
        /** Business's number for the journal, once it has one. */
        public string|null $journalNumber,
        public string|null $lastError,
        /** Whether the user may send it to Business now, and it can be sent. */
        public bool $canRetry,
    ) {}

    public static function fromModel(LedgerPosting $posting, bool $mayRetry): self
    {
        $snapshot = $posting->source_snapshot;
        $reference = $snapshot['reference'];

        return new self(
            id: $posting->id,
            date: CarbonImmutable::parse($snapshot['date']),
            description: $snapshot['description'],
            reference: $reference !== null && $reference !== '' ? $reference : null,
            isReversal: $posting->kind === LedgerPostingKind::Reversal,
            amount: $posting->status === LedgerPostingStatus::Unprepared
                ? null
                : $snapshot['currency'] . ' ' . number_format((float) $posting->total(), 2),
            status: $posting->status,
            journalNumber: $posting->journal_number,
            lastError: $posting->last_error ?: null,
            canRetry: $mayRetry && $posting->canBeSentNow(),
        );
    }
}
