<?php

declare(strict_types=1);

namespace App\Models\Tenant;

use App\Enums\Tenant\LedgerPostingKind;
use App\Enums\Tenant\LedgerPostingStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A journal owed to the Business general ledger for one cash movement. `source_snapshot` describes the journal
 * in flow-ledger's own terms (account roles, branches, cost codes) when the movement happens; it becomes the
 * frozen `payload` once each role is resolved to a Business account.
 *
 * @phpstan-type SnapshotLine array{role: string, branch_id?: int, cost_code_id?: int, side: string, amount: numeric-string, description: string|null}
 * @phpstan-type SourceSnapshot array{date: string, currency: string, description: string, reference: string|null, lines: list<SnapshotLine>}
 * @phpstan-type Destination array{base_url: string, resource: string, client_id: string}
 * @phpstan-type JournalLine array{account_id: int, side: string, amount: numeric-string, description: string|null, project_code: null, cost_center_code: null}
 * @phpstan-type JournalPayload array{external_id: string, kind: string, related_external_id: string|null, source_transaction_date: string, accounting_date: string, currency: string, description: string, reference: string|null, lines: list<JournalLine>}
 *
 * @property int $id
 * @property string $external_id
 * @property LedgerPostingKind $kind
 * @property int|null $reverses_posting_id
 * @property string $sourceable_type
 * @property int $sourceable_id
 * @property SourceSnapshot $source_snapshot
 * @property JournalPayload|null $payload
 * @property Destination|null $destination
 * @property LedgerPostingStatus $status
 * @property string|null $receipt_id
 * @property string|null $journal_number
 * @property string|null $error_code
 * @property string|null $last_error
 * @property int $attempts
 * @property \Illuminate\Support\Carbon|null $next_attempt_at
 * @property \Illuminate\Support\Carbon|null $posted_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read LedgerPosting|null $reverses
 * @property-read LedgerPosting|null $reversal
 * @property-read Model|\Eloquent $sourceable
 *
 * @mixin \Eloquent
 */
class LedgerPosting extends Model
{
    /** @use HasFactory<\Database\Factories\Tenant\LedgerPostingFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'kind' => LedgerPostingKind::class,
            'status' => LedgerPostingStatus::class,
            'source_snapshot' => 'array',
            'payload' => 'array',
            'destination' => 'array',
            'attempts' => 'integer',
            'next_attempt_at' => 'datetime',
            'posted_at' => 'datetime',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function sourceable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<LedgerPosting, $this> */
    public function reverses(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_posting_id');
    }

    /** @return HasOne<LedgerPosting, $this> */
    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reverses_posting_id');
    }

    /** Business doesn't hold it yet, and nothing stops flow-ledger sending it. An unprepared one is prepared again first. */
    public function canBeSentNow(): bool
    {
        return $this->receipt_id === null
            && in_array($this->status, [LedgerPostingStatus::Pending, LedgerPostingStatus::AwaitingMapping, LedgerPostingStatus::Unprepared], true);
    }

    /**
     * What the journal moves: the sum of its debits, which equals its credits.
     *
     * @return numeric-string
     */
    public function total(): string
    {
        return Money::sum(array_map(
            fn(array $line): string => $line['amount'],
            array_filter($this->source_snapshot['lines'], fn(array $line): bool => $line['side'] === 'debit'),
        ));
    }
}
