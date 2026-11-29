<?php

declare(strict_types=1);

namespace App\Models\Tenant;

use App\Enums\Tenant\LedgerReconciliationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The latest reconciliation of one calendar month's journals against Business. `totals` holds, per currency,
 * what flow-ledger recorded and posted and what Business received and posted; `account_totals` holds the posted
 * debits and credits of each Business account on both sides; `differences` lists where the two disagree
 * (capped, with the full count in `difference_count`).
 *
 * @phpstan-type CurrencyTotals array{journals: int, total: numeric-string, posted_total: numeric-string, business_journals: int, business_total: numeric-string, business_ledger_total: numeric-string|null}
 * @phpstan-type AccountTotals array{currency: string, account_id: int, account: string, debit_total: numeric-string, credit_total: numeric-string, business_debit_total: numeric-string, business_credit_total: numeric-string}
 * @phpstan-type Difference array{type: string, external_id: string|null, posting_id: int|null, cashbook_entry_id: int|null, account: string|null, date: string|null, currency: string|null, flow_ledger_amount: numeric-string|null, business_amount: numeric-string|null}
 *
 * @property int $id
 * @property \Illuminate\Support\Carbon $period
 * @property LedgerReconciliationStatus $status
 * @property array<string, CurrencyTotals> $totals
 * @property list<AccountTotals> $account_totals
 * @property list<Difference> $differences
 * @property int $difference_count
 * @property int $corrected_count
 * @property int $unsent_count
 * @property int|null $as_of_sequence
 * @property string|null $error
 * @property string|null $notified_fingerprint
 * @property \Illuminate\Support\Carbon $ran_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @mixin \Eloquent
 */
class LedgerReconciliation extends Model
{
    /** @use HasFactory<\Database\Factories\Tenant\LedgerReconciliationFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    /** Whether people should look at this month: Business disagreed, or couldn't be read. */
    public function needsAttention(): bool
    {
        return $this->status !== LedgerReconciliationStatus::Matched;
    }

    /**
     * Whether both sides posted the same debits and the same credits to the account.
     *
     * @param AccountTotals $account
     */
    public static function accountAgrees(array $account): bool
    {
        return bccomp($account['debit_total'], $account['business_debit_total'], 2) === 0
            && bccomp($account['credit_total'], $account['business_credit_total'], 2) === 0;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'period' => 'date',
            'status' => LedgerReconciliationStatus::class,
            'totals' => 'array',
            'account_totals' => 'array',
            'differences' => 'array',
            'difference_count' => 'integer',
            'corrected_count' => 'integer',
            'unsent_count' => 'integer',
            'as_of_sequence' => 'integer',
            'ran_at' => 'datetime',
        ];
    }
}
