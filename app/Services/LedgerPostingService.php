<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Tenant\LedgerPostingKind;
use App\Enums\Tenant\LedgerPostingStatus;
use App\Models\Tenant\CashbookEntry;
use App\Models\Tenant\LedgerPosting;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\RetirementRequest;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Records the journal each cash movement owes the general ledger. Callers run these inside the transaction
 * that records the movement, so the movement and its journal commit or roll back together; the journal is
 * queued for Business once that transaction commits.
 *
 * @phpstan-import-type SourceSnapshot from LedgerPosting
 */
class LedgerPostingService
{
    public function __construct(
        private readonly AccountingIntegrationService $integration,
        private readonly LedgerJournalBuilder $journals,
        private readonly LedgerDeliveryService $delivery,
    ) {}

    public function recordDisbursement(PaymentRequest $request): void
    {
        $this->record($request, today()->toDateString(), fn(): array => $this->journals->disbursement($request));
    }

    public function recordSettlement(RetirementRequest $retirement): void
    {
        $this->record($retirement, today()->toDateString(), fn(): array => $this->journals->settlement($retirement));
    }

    public function recordManualReceipt(CashbookEntry $entry): void
    {
        $this->record($entry, $entry->entry_date->toDateString(), fn(): array => $this->journals->manualReceipt($entry));
    }

    /**
     * Reverses every journal recorded for a movement that is being undone. This runs even when the integration
     * has since been switched off: a journal already owed to the ledger must still be taken back out of it.
     * Movements from before go-live have no journal, so there is nothing to reverse.
     *
     * @param Model $source
     *
     * @return int How many journals were reversed
     */
    public function reverseFor(Model $source): int
    {
        $originals = LedgerPosting::query()
            ->where('sourceable_type', $source->getMorphClass())
            ->where('sourceable_id', $source->getKey())
            ->where('kind', LedgerPostingKind::Entry)
            ->whereDoesntHave('reversal')
            ->get();

        foreach ($originals as $original) {
            $reversal = LedgerPosting::create([
                'external_id' => "{$original->external_id}:reversal",
                'kind' => LedgerPostingKind::Reversal,
                'reverses_posting_id' => $original->id,
                'sourceable_type' => $original->sourceable_type,
                'sourceable_id' => $original->sourceable_id,
                'source_snapshot' => $this->journals->reversal($original),
                'status' => LedgerPostingStatus::Pending,
            ]);
            $this->delivery->dispatch($reversal);
        }

        return $originals->count();
    }

    /**
     * @param Model $source
     * @param string $date
     * @param Closure(): SourceSnapshot $snapshot
     */
    private function record(Model $source, string $date, Closure $snapshot): void
    {
        if (! $this->integration->postsMovementsDated($date)) {
            return;
        }

        $posting = LedgerPosting::create([
            'external_id' => 'flow-ledger:posting:' . Str::uuid()->toString(),
            'kind' => LedgerPostingKind::Entry,
            'sourceable_type' => $source->getMorphClass(),
            'sourceable_id' => $source->getKey(),
            'source_snapshot' => $snapshot(),
            'status' => LedgerPostingStatus::Pending,
        ]);
        $this->delivery->dispatch($posting);
    }
}
