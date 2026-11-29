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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use Throwable;

/**
 * Records the journal each cash movement owes the general ledger. Callers run these inside the transaction
 * that records the movement, so the movement and its journal commit or roll back together; the journal is
 * queued for Business once that transaction commits.
 *
 * Recording a journal never stops the movement itself. Each journal is built and saved inside its own
 * savepoint; if that fails, the error is reported and the journal is kept as `Unprepared`, to be prepared
 * again once the cause is fixed.
 *
 * @phpstan-import-type SourceSnapshot from LedgerPosting
 */
class LedgerPostingService
{
    /** Shown on the journal; the error itself is reported, since it can carry internal detail. */
    private const string UNPREPARED = 'This journal could not be prepared, so it has not been sent. The error has been reported to support.';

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
     * Movements from before go-live have no journal, so there is nothing to reverse, and a journal that was
     * never prepared is simply no longer owed.
     *
     * @param Model $source
     *
     * @return int How many reversals were recorded
     */
    public function reverseFor(Model $source): int
    {
        $originals = LedgerPosting::query()
            ->where('sourceable_type', $source->getMorphClass())
            ->where('sourceable_id', $source->getKey())
            ->where('kind', LedgerPostingKind::Entry)
            ->whereDoesntHave('reversal')
            ->get();

        $reversed = 0;
        foreach ($originals as $original) {
            // Conditional, so a journal prepared again at the same moment is reversed instead of dropped.
            $dropped = LedgerPosting::query()->whereKey($original->id)->where('status', LedgerPostingStatus::Unprepared)->update([
                'status' => LedgerPostingStatus::Reversed,
                'last_error' => 'The movement was undone before this journal could be prepared, so nothing is owed.',
            ]);
            if ($dropped === 1) {
                continue;
            }

            $attributes = [
                'external_id' => "{$original->external_id}:reversal",
                'kind' => LedgerPostingKind::Reversal,
                'reverses_posting_id' => $original->id,
                'sourceable_type' => $original->sourceable_type,
                'sourceable_id' => $original->sourceable_id,
            ];
            if ($this->saveOrKeepUnprepared($attributes, today()->toDateString(), fn(): array => $this->journals->reversal($original->refresh()))) {
                $reversed++;
            }
        }

        return $reversed;
    }

    /**
     * Builds an `Unprepared` journal again from the movement it belongs to, keeping the date it was first
     * recorded for. The journal is locked and checked again first, so two requests can't both prepare it, and a
     * journal whose movement was undone meanwhile stays dropped. Returns false if it isn't (or is no longer)
     * waiting to be prepared, or still can't be built.
     *
     * @param LedgerPosting $posting
     */
    public function prepareAgain(LedgerPosting $posting): bool
    {
        try {
            $prepared = DB::transaction(function () use ($posting): bool {
                $locked = LedgerPosting::query()->lockForUpdate()->find($posting->id);
                if ($locked === null || $locked->status !== LedgerPostingStatus::Unprepared) {
                    return false;
                }

                $locked->update([
                    'source_snapshot' => [...$this->rebuild($locked), 'date' => $locked->source_snapshot['date']],
                    'status' => LedgerPostingStatus::Pending,
                    'last_error' => null,
                    'next_attempt_at' => null,
                ]);

                return true;
            });
        } catch (Throwable $exception) {
            report($exception);
            $prepared = false;
        }

        $posting->refresh();

        return $prepared;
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

        $this->saveOrKeepUnprepared([
            'external_id' => 'flow-ledger:posting:' . Str::uuid()->toString(),
            'kind' => LedgerPostingKind::Entry,
            'sourceable_type' => $source->getMorphClass(),
            'sourceable_id' => $source->getKey(),
        ], $date, $snapshot);
    }

    /**
     * Saves the journal and queues it once the movement commits. If building or saving it fails, the savepoint
     * is rolled back, leaving the movement's own transaction usable, and the journal is kept as `Unprepared`.
     *
     * If even that record can't be saved, the error is reported and the movement still goes through: the
     * monthly reconciliation lists any cash movement left without a journal.
     *
     * @param array<string, mixed> $attributes
     * @param string $date
     * @param Closure(): SourceSnapshot $snapshot
     *
     * @return bool Whether a journal, prepared or not, was saved
     */
    private function saveOrKeepUnprepared(array $attributes, string $date, Closure $snapshot): bool
    {
        try {
            DB::transaction(function () use ($attributes, $snapshot): void {
                $posting = LedgerPosting::create([...$attributes, 'source_snapshot' => $snapshot(), 'status' => LedgerPostingStatus::Pending]);
                $this->delivery->dispatch($posting);
            });

            return true;
        } catch (Throwable $exception) {
            report($exception);
        }

        try {
            DB::transaction(fn() => LedgerPosting::create([
                ...$attributes,
                'source_snapshot' => ['date' => $date, 'currency' => '', 'description' => 'Journal not prepared yet', 'reference' => null, 'lines' => []],
                'status' => LedgerPostingStatus::Unprepared,
                'last_error' => self::UNPREPARED,
            ]));

            return true;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }

    /**
     * @param LedgerPosting $posting
     *
     * @return SourceSnapshot
     */
    private function rebuild(LedgerPosting $posting): array
    {
        if ($posting->kind === LedgerPostingKind::Reversal) {
            return $this->journals->reversal($posting->reverses()->firstOrFail());
        }

        $source = $posting->sourceable()->firstOrFail();

        return match (true) {
            $source instanceof PaymentRequest => $this->journals->disbursement($source),
            $source instanceof RetirementRequest => $this->journals->settlement($source),
            $source instanceof CashbookEntry => $this->journals->manualReceipt($source),
            default => throw new LogicException('No journal is built for a ' . $source::class . '.'),
        };
    }
}
