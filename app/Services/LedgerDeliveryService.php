<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Tenant\LedgerAccountRole;
use App\Enums\Tenant\LedgerPostingKind;
use App\Enums\Tenant\LedgerPostingStatus;
use App\Jobs\SendLedgerPostingToAccounting;
use App\Models\Tenant;
use App\Models\Tenant\AccountingAccountMapping;
use App\Models\Tenant\Branch;
use App\Models\Tenant\CostCode;
use App\Models\Tenant\LedgerPosting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Sends recorded journals to Business. A journal is first resolved: each account role becomes the Business
 * account the tenant picked for it, and the payload and destination are frozen. From then on every retry sends
 * exactly the same submission, which Business treats as a duplicate rather than a second journal. Once Business
 * holds a receipt, the change feed keeps the posting's status current.
 *
 * @phpstan-import-type Destination from LedgerPosting
 * @phpstan-import-type JournalLine from LedgerPosting
 * @phpstan-import-type JournalPayload from LedgerPosting
 * @phpstan-import-type SnapshotLine from LedgerPosting
 */
class LedgerDeliveryService
{
    public const string JOURNALS_PATH = '/api/v1/external-journals/journals';

    /** Statuses from which nothing more is sent: Business has the journal, or a person must decide what next. */
    private const array SETTLED = [
        LedgerPostingStatus::Posted,
        LedgerPostingStatus::Reversed,
        LedgerPostingStatus::Rejected,
        LedgerPostingStatus::Conflict,
        LedgerPostingStatus::Invalid,
    ];

    public function __construct(
        private readonly AccountingIntegrationService $integration,
        private readonly AccountingBusinessClient $client,
    ) {}

    /**
     * Queues the posting once the transaction that recorded it commits.
     *
     * @param LedgerPosting $posting
     */
    public function dispatch(LedgerPosting $posting): void
    {
        DB::connection()->afterCommit(fn() => $this->queue($posting));
    }

    /**
     * Queues the posting now. Only a worker-backed queue is used, so a request never waits on Business;
     * otherwise the scheduled recovery sends it.
     *
     * @param LedgerPosting $posting
     */
    public function queue(LedgerPosting $posting): void
    {
        $tenant = tenant();
        if (! $tenant instanceof Tenant) {
            throw new RuntimeException('Sending a journal to Business needs a tenant context.');
        }

        if (! $this->integration->hasQueueWorker()) {
            return;
        }

        try {
            SendLedgerPostingToAccounting::dispatch($tenant->tenantId(), $posting->id)
                ->onConnection(config()->string('accounting-integration.queue_connection'))
                ->onQueue(config()->string('accounting-integration.queue'));
        } catch (Throwable $exception) {
            // The scheduled recovery picks the posting up when queueing fails.
            report($exception);
        }
    }

    public function send(int $postingId): void
    {
        if (! $this->prepare($postingId)) {
            return;
        }

        DB::transaction(function () use ($postingId): void {
            $posting = LedgerPosting::query()->lockForUpdate()->findOrFail($postingId);
            $payload = $posting->payload;
            if ($posting->receipt_id !== null || $payload === null || $posting->destination === null) {
                return;
            }
            $destination = $this->onBusinessUrl($posting->destination);
            $posting->destination = $destination;

            try {
                $this->recordResponse($posting, $this->client->request($destination, 'POST', self::JOURNALS_PATH, $payload));
            } catch (ConnectionException) {
                $this->retryLater($posting, 'Business or IAM could not be reached; the same journal will be sent again.', $this->backoffSeconds($posting));
            } catch (RuntimeException $exception) {
                $this->retryLater($posting, $exception->getMessage(), 300);
            }

            $posting->save();
        });
    }

    /**
     * Postings frozen when each tenant had its own Business address move to the central one. The frozen resource
     * still names the same Business organisation, so the journal lands in the same ledger.
     *
     * @param Destination $destination
     *
     * @return Destination
     */
    private function onBusinessUrl(array $destination): array
    {
        $businessUrl = $this->client->businessUrl();
        if ($businessUrl !== null && $destination['base_url'] !== $businessUrl) {
            $destination['base_url'] = $businessUrl;
        }

        return $destination;
    }

    /**
     * Applies an entry snapshot from Business (a submission response or a change-feed row) to the posting.
     *
     * @param LedgerPosting $posting
     * @param array<array-key, mixed> $entry
     */
    public function applyEntry(LedgerPosting $posting, array $entry): void
    {
        $status = LedgerPostingStatus::tryFrom(is_string($entry['status'] ?? null) ? $entry['status'] : '');
        if ($status !== null) {
            $posting->status = $status;
        }

        if ($posting->receipt_id === null && is_string($entry['receipt_id'] ?? null)) {
            $posting->receipt_id = $entry['receipt_id'];
        }

        $error = is_array($entry['error'] ?? null) ? $entry['error'] : [];
        $posting->error_code = is_string($error['code'] ?? null) ? Str::limit($error['code'], 60, '') : null;
        $posting->last_error = is_string($error['message'] ?? null) ? Str::limit($error['message'], 500, '') : null;

        $journal = is_array($entry['journal'] ?? null) ? $entry['journal'] : [];
        if (is_string($journal['number'] ?? null)) {
            $posting->journal_number = Str::limit($journal['number'], 100, '');
        }

        if (is_string($entry['posted_at'] ?? null)) {
            $posting->posted_at = Carbon::parse($entry['posted_at']);
        }

        $posting->next_attempt_at = null;
    }

    /**
     * Resolves and freezes the journal if it isn't yet, and counts the attempt before anything is sent, so a
     * worker killed mid-request still leaves evidence that Business may hold the journal.
     *
     * @param int $postingId
     */
    private function prepare(int $postingId): bool
    {
        return DB::transaction(function () use ($postingId): bool {
            $posting = LedgerPosting::query()->lockForUpdate()->findOrFail($postingId);
            if ($posting->receipt_id !== null || $posting->status === LedgerPostingStatus::Unprepared || in_array($posting->status, self::SETTLED, true)) {
                return false;
            }

            if (! $this->integration->isActive()) {
                $this->defer($posting, 'The accounting integration is switched off; this journal will be sent once it is back on.');

                return false;
            }

            if ($posting->payload === null && ! $this->resolve($posting)) {
                return false;
            }

            $posting->attempts++;
            $posting->save();

            return true;
        });
    }

    private function resolve(LedgerPosting $posting): bool
    {
        if ($posting->kind === LedgerPostingKind::Reversal) {
            return $this->resolveReversal($posting);
        }

        $destination = $this->integration->destination();
        if ($destination === null) {
            $this->defer($posting, 'The Business address is not configured, the organisation is not linked to IAM, or the IAM client is not configured.');

            return false;
        }

        $snapshot = $posting->source_snapshot;
        $mappings = AccountingAccountMapping::query()->get()->keyBy(fn(AccountingAccountMapping $mapping): string => $this->mappingKey($mapping->role, $mapping->mappable_type, $mapping->mappable_id));

        $lines = [];
        $unmapped = [];
        foreach ($snapshot['lines'] as $line) {
            [$mappableType, $mappableId] = $this->mappableOf($line);
            $mapping = $mappings->get($this->mappingKey(LedgerAccountRole::from($line['role']), $mappableType, $mappableId));

            if ($mapping === null) {
                $unmapped[] = $this->describeRole($line);

                continue;
            }

            $lines[] = $this->journalLine($mapping->business_account_id, $line['side'], $line['amount'], $line['description']);
        }

        if ($unmapped !== []) {
            $posting->status = LedgerPostingStatus::AwaitingMapping;
            $posting->last_error = Str::limit('No Business account picked for ' . implode(', ', array_unique($unmapped)) . '.', 500, '');
            $posting->next_attempt_at = now()->addMinutes(5);
            $posting->save();

            return false;
        }

        $posting->destination = $destination;
        $posting->payload = [
            'external_id' => $posting->external_id,
            'kind' => LedgerPostingKind::Entry->value,
            'related_external_id' => null,
            'source_transaction_date' => $snapshot['date'],
            'accounting_date' => $snapshot['date'],
            'currency' => $snapshot['currency'],
            'description' => $snapshot['description'],
            'reference' => $snapshot['reference'],
            'lines' => $lines,
        ];
        $posting->status = LedgerPostingStatus::Pending;
        $posting->last_error = null;

        return true;
    }

    /**
     * A reversal repeats the original's frozen lines on the opposite side, sent to the same destination, so it
     * undoes exactly what Business posted even if the tenant has since picked different accounts.
     *
     * @param LedgerPosting $posting
     */
    private function resolveReversal(LedgerPosting $posting): bool
    {
        $original = $posting->reverses()->firstOrFail();

        if (in_array($original->status, [LedgerPostingStatus::Rejected, LedgerPostingStatus::Conflict, LedgerPostingStatus::Invalid], true)) {
            $posting->status = $original->status;
            $posting->last_error = 'The original journal never reached the ledger, so there is nothing to reverse.';
            $posting->next_attempt_at = null;
            $posting->save();

            return false;
        }

        if ($original->payload === null || $original->destination === null || $original->receipt_id === null) {
            $this->defer($posting, 'Waiting for the original journal to reach Business.');

            return false;
        }

        $snapshot = $posting->source_snapshot;
        $posting->destination = $original->destination;
        $posting->payload = [
            ...$original->payload,
            'external_id' => $posting->external_id,
            'kind' => LedgerPostingKind::Reversal->value,
            'related_external_id' => $original->external_id,
            'source_transaction_date' => $snapshot['date'],
            'accounting_date' => $snapshot['date'],
            'description' => $snapshot['description'],
            'lines' => array_map(
                fn(array $line): array => $this->journalLine($line['account_id'], $line['side'] === 'debit' ? 'credit' : 'debit', $line['amount'], $line['description']),
                $original->payload['lines'],
            ),
        ];
        $posting->status = LedgerPostingStatus::Pending;
        $posting->last_error = null;

        return true;
    }

    private function recordResponse(LedgerPosting $posting, Response $response): void
    {
        $status = $response->status();

        if ($status === 202 || $status === 200) {
            $data = $response->json('data');
            if (! is_array($data) || ! $this->matches($posting, $data)) {
                $this->settle($posting, LedgerPostingStatus::Conflict, 'Business answered with a receipt that does not match this journal. Check the journal in Business before doing anything else.');

                return;
            }

            $this->applyEntry($posting, $data);

            return;
        }

        if ($status === 409) {
            $this->settle($posting, LedgerPostingStatus::Conflict, 'Business already holds a different journal under this ID.');

            return;
        }

        if ($status === 422) {
            $message = $response->json('message');
            $this->settle($posting, LedgerPostingStatus::Invalid, is_string($message) && $message !== '' ? $message : 'Business refused the journal as invalid.');

            return;
        }

        if ($status === 429) {
            $retryAfter = $response->header('Retry-After');
            $this->retryLater($posting, 'Business asked for fewer requests; the same journal will be sent again.', is_numeric($retryAfter) ? max(1, (int) $retryAfter) : 60);

            return;
        }

        $reason = match ($status) {
            401, 403 => "Business refused the request (HTTP {$status}): check the integration is enabled in Business and allowed to submit journals.",
            default => "Business could not take the journal (HTTP {$status}); the same journal will be sent again.",
        };
        $this->retryLater($posting, $reason, $this->backoffSeconds($posting));
    }

    /**
     * Business echoes the normalised submission's SHA-256, so a receipt that belongs to anything other than this
     * exact journal is caught before its status is trusted.
     *
     * @param LedgerPosting $posting
     * @param array<array-key, mixed> $data
     */
    private function matches(LedgerPosting $posting, array $data): bool
    {
        $payload = $posting->payload ?? [];
        $canonical = [];
        foreach (['external_id', 'kind', 'related_external_id', 'source_transaction_date', 'accounting_date', 'currency', 'description', 'reference'] as $key) {
            $canonical[$key] = $payload[$key] ?? null;
        }

        $canonical['lines'] = array_map(fn(array $line): array => [
            'account_id' => $line['account_id'],
            'side' => $line['side'],
            'amount' => $line['amount'],
            'description' => $line['description'],
            'project_code' => null,
            'cost_center_code' => null,
        ], $payload['lines'] ?? []);

        $hash = hash('sha256', json_encode($canonical, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return ($data['external_id'] ?? null) === $posting->external_id
            && is_string($data['receipt_id'] ?? null) && Str::isUuid($data['receipt_id'])
            && ($data['submission_hash'] ?? null) === $hash;
    }

    /**
     * @param int $accountId
     * @param string $side
     * @param numeric-string $amount
     * @param string|null $description
     *
     * @return JournalLine
     */
    private function journalLine(int $accountId, string $side, string $amount, string|null $description): array
    {
        return [
            'account_id' => $accountId,
            'side' => $side,
            'amount' => $amount,
            'description' => $description,
            'project_code' => null,
            'cost_center_code' => null,
        ];
    }

    /**
     * @param SnapshotLine $line
     *
     * @return array{0: string|null, 1: int|null}
     */
    private function mappableOf(array $line): array
    {
        return match (true) {
            isset($line['branch_id']) => [(new Branch())->getMorphClass(), $line['branch_id']],
            isset($line['cost_code_id']) => [(new CostCode())->getMorphClass(), $line['cost_code_id']],
            default => [null, null],
        };
    }

    private function mappingKey(LedgerAccountRole $role, string|null $mappableType, int|null $mappableId): string
    {
        return "{$role->value}|{$mappableType}|{$mappableId}";
    }

    /** @param SnapshotLine $line */
    private function describeRole(array $line): string
    {
        return match (true) {
            isset($line['branch_id']) => 'branch cash at ' . (Branch::query()->find($line['branch_id'])->name ?? "branch #{$line['branch_id']}"),
            isset($line['cost_code_id']) => 'expense under cost code ' . (CostCode::query()->find($line['cost_code_id'])->code ?? "#{$line['cost_code_id']}"),
            default => str_replace('_', ' ', $line['role']),
        };
    }

    private function defer(LedgerPosting $posting, string $reason): void
    {
        $posting->last_error = $reason;
        $posting->next_attempt_at = now()->addMinutes(5);
        $posting->save();
    }

    private function settle(LedgerPosting $posting, LedgerPostingStatus $status, string $reason): void
    {
        $posting->status = $status;
        $posting->last_error = Str::limit($reason, 500, '');
        $posting->next_attempt_at = null;
    }

    private function retryLater(LedgerPosting $posting, string $reason, int $seconds): void
    {
        $posting->last_error = Str::limit($reason, 500, '');
        $posting->next_attempt_at = now()->addSeconds($seconds);
    }

    /** Doubles from 30 seconds up to an hour, so an outage is not hammered. */
    private function backoffSeconds(LedgerPosting $posting): int
    {
        return min(3600, 30 * (2 ** min($posting->attempts, 7)));
    }
}
