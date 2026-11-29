<?php

declare(strict_types=1);

namespace Database\Factories\Tenant;

use App\Enums\Tenant\LedgerReconciliationStatus;
use App\Models\Tenant\LedgerReconciliation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LedgerReconciliation>
 */
class LedgerReconciliationFactory extends Factory
{
    protected $model = LedgerReconciliation::class;

    /**
     * This month, matching Business: two GHS journals of 300.00 in all, both posted, advances paid from cash.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'period' => now()->startOfMonth()->toDateString(),
            'status' => LedgerReconciliationStatus::Matched,
            'totals' => ['GHS' => [
                'journals' => 2,
                'total' => '300.00',
                'posted_total' => '300.00',
                'business_journals' => 2,
                'business_total' => '300.00',
                'business_ledger_total' => '300.00',
            ]],
            'account_totals' => [
                ['currency' => 'GHS', 'account_id' => 2111, 'account' => '1111 · Petty Cash – Head Office', 'debit_total' => '0.00', 'credit_total' => '300.00', 'business_debit_total' => '0.00', 'business_credit_total' => '300.00'],
                ['currency' => 'GHS', 'account_id' => 2101, 'account' => '1150 · Staff Advances', 'debit_total' => '300.00', 'credit_total' => '0.00', 'business_debit_total' => '300.00', 'business_credit_total' => '0.00'],
            ],
            'differences' => [],
            'difference_count' => 0,
            'ran_at' => now(),
        ];
    }

    /** One journal flow-ledger holds Business's receipt for is missing from Business. */
    public function withDifferences(): static
    {
        return $this->state(fn(): array => [
            'status' => LedgerReconciliationStatus::Differences,
            'differences' => [[
                'type' => 'missing_in_business',
                'external_id' => 'flow-ledger:posting:00000000-0000-4000-8000-000000000001',
                'posting_id' => null,
                'cashbook_entry_id' => null,
                'account' => null,
                'date' => now()->toDateString(),
                'currency' => 'GHS',
                'flow_ledger_amount' => '100.00',
                'business_amount' => null,
            ]],
            'difference_count' => 1,
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn(): array => [
            'status' => LedgerReconciliationStatus::Failed,
            'error' => 'Business could not be read, so this month was not reconciled.',
        ]);
    }
}
