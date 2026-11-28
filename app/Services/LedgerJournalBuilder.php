<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Tenant\LedgerAccountRole;
use App\Enums\Tenant\PaymentRequestType;
use App\Models\Tenant\CashbookEntry;
use App\Models\Tenant\CostCode;
use App\Models\Tenant\Currency;
use App\Models\Tenant\LedgerPosting;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\PaymentRequestItem;
use App\Models\Tenant\RetirementRequest;
use App\Models\Tenant\RetirementRequestItem;
use App\Support\Money;
use Illuminate\Support\Collection;

/**
 * Describes the journal each cash movement owes the general ledger, in flow-ledger's own terms: account roles
 * against branches and cost codes, not Business accounts. Every journal balances.
 *
 * @phpstan-import-type SnapshotLine from LedgerPosting
 * @phpstan-import-type SourceSnapshot from LedgerPosting
 */
class LedgerJournalBuilder
{
    /**
     * An expense is spent the moment it is paid out; an advance is cash the staff member still owes an account of.
     *
     * @param PaymentRequest $request
     *
     * @return SourceSnapshot
     */
    public function disbursement(PaymentRequest $request): array
    {
        $total = Money::of($request->getAttribute('total_amount'));

        $debits = $request->type === PaymentRequestType::Advance->value
            ? [$this->line(LedgerAccountRole::StaffAdvances, 'debit', $total)]
            : $this->expenseLines($request->items()->with('costCode')->get());

        return $this->snapshot(
            today()->toDateString(),
            $request->currency,
            "Disbursement of payment request #{$request->id}",
            "Payment request #{$request->id}",
            [...$debits, $this->line(LedgerAccountRole::BranchCash, 'credit', $total, branchId: $request->branch_id)],
        );
    }

    /**
     * Retiring an advance turns it into the expenses it was spent on, and the branch cash pays or receives
     * whatever the staff member spent beyond or short of it.
     *
     * @param RetirementRequest $retirement
     *
     * @return SourceSnapshot
     */
    public function settlement(RetirementRequest $retirement): array
    {
        $paymentRequest = $retirement->paymentRequest()->firstOrFail();
        $difference = Money::of($retirement->getAttribute('difference_amount'));

        $lines = [
            ...$this->expenseLines($retirement->items()->with('costCode')->get()),
            $this->line(LedgerAccountRole::StaffAdvances, 'credit', Money::of($paymentRequest->getAttribute('total_amount'))),
        ];

        if ($retirement->difference_type === 'pay_to_staff') {
            $lines[] = $this->line(LedgerAccountRole::BranchCash, 'credit', $difference, branchId: $paymentRequest->branch_id);
        } elseif ($retirement->difference_type === 'refund_to_company') {
            $lines[] = $this->line(LedgerAccountRole::BranchCash, 'debit', $difference, branchId: $paymentRequest->branch_id);
        }

        return $this->snapshot(
            today()->toDateString(),
            $paymentRequest->currency,
            "Retirement #{$retirement->id} of payment request #{$paymentRequest->id}",
            "Retirement #{$retirement->id}",
            $lines,
        );
    }

    /**
     * @param CashbookEntry $entry
     *
     * @return SourceSnapshot
     */
    public function manualReceipt(CashbookEntry $entry): array
    {
        $cashbook = $entry->cashbook;
        $amount = Money::of($entry->getAttribute('amount'));

        return $this->snapshot(
            $entry->entry_date->toDateString(),
            $cashbook->currency,
            'Cash received into the branch cashbook',
            $entry->reference,
            [
                $this->line(LedgerAccountRole::BranchCash, 'debit', $amount, branchId: $cashbook->branch_id),
                $this->line(LedgerAccountRole::CashClearing, 'credit', $amount),
            ],
        );
    }

    /**
     * Undoes a journal by repeating every line on the opposite side.
     *
     * @param LedgerPosting $original
     *
     * @return SourceSnapshot
     */
    public function reversal(LedgerPosting $original): array
    {
        $snapshot = $original->source_snapshot;

        return [
            ...$snapshot,
            'date' => today()->toDateString(),
            'description' => "Reversal of {$snapshot['description']}",
            'lines' => array_map(
                fn(array $line): array => ['side' => $line['side'] === 'debit' ? 'credit' : 'debit'] + $line,
                $snapshot['lines'],
            ),
        ];
    }

    /**
     * One debit per cost code, so the ledger shows spending by what it was for rather than line by line.
     *
     * @param Collection<int, PaymentRequestItem>|Collection<int, RetirementRequestItem> $items
     *
     * @return list<SnapshotLine>
     */
    private function expenseLines(Collection $items): array
    {
        /** @var array<int, list<PaymentRequestItem|RetirementRequestItem>> $byCostCode */
        $byCostCode = [];
        foreach ($items as $item) {
            $byCostCode[$item->cost_code_id ?? 0][] = $item;
        }

        $lines = [];
        foreach ($byCostCode as $costCodeId => $group) {
            $amount = Money::sum(array_map(fn(PaymentRequestItem|RetirementRequestItem $item): mixed => $item->getAttribute('amount'), $group));
            $costCode = $group[0]->costCode;

            $lines[] = $costCode instanceof CostCode
                ? $this->line(LedgerAccountRole::Expense, 'debit', $amount, costCodeId: $costCodeId, description: "{$costCode->code} {$costCode->name}")
                : $this->line(LedgerAccountRole::UncodedExpense, 'debit', $amount, description: 'Items with no cost code');
        }

        return $lines;
    }

    /**
     * @param LedgerAccountRole $role
     * @param string $side
     * @param numeric-string $amount
     * @param int|null $branchId
     * @param int|null $costCodeId
     * @param string|null $description
     *
     * @return SnapshotLine
     */
    private function line(LedgerAccountRole $role, string $side, string $amount, int|null $branchId = null, int|null $costCodeId = null, string|null $description = null): array
    {
        return array_filter(
            ['role' => $role->value, 'branch_id' => $branchId, 'cost_code_id' => $costCodeId],
            fn(int|string|null $value): bool => $value !== null,
        ) + ['side' => $side, 'amount' => $amount, 'description' => $description];
    }

    /**
     * @param string $date
     * @param Currency|null $currency
     * @param string $description
     * @param string|null $reference
     * @param list<SnapshotLine> $lines
     *
     * @return SourceSnapshot
     */
    private function snapshot(string $date, Currency|null $currency, string $description, string|null $reference, array $lines): array
    {
        return [
            'date' => $date,
            'currency' => strtoupper((string) $currency?->short_name),
            'description' => $description,
            'reference' => $reference,
            'lines' => $lines,
        ];
    }
}
