<?php

declare(strict_types=1);

namespace Database\Factories\Tenant;

use App\Enums\Tenant\LedgerPostingKind;
use App\Enums\Tenant\LedgerPostingStatus;
use App\Models\Tenant\LedgerPosting;
use App\Models\Tenant\PaymentRequest;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LedgerPosting>
 */
class LedgerPostingFactory extends Factory
{
    protected $model = LedgerPosting::class;

    /**
     * A pending journal for an advance disbursed from the test branch.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'external_id' => 'flow-ledger:posting:' . Str::uuid()->toString(),
            'kind' => LedgerPostingKind::Entry,
            'sourceable_type' => (new PaymentRequest())->getMorphClass(),
            'sourceable_id' => PaymentRequest::factory(),
            'source_snapshot' => [
                'date' => today()->toDateString(),
                'currency' => 'GHS',
                'description' => 'Disbursement of payment request',
                'reference' => null,
                'lines' => [
                    ['role' => 'staff_advances', 'side' => 'debit', 'amount' => '100.00', 'description' => null],
                    ['role' => 'branch_cash', 'branch_id' => 1, 'side' => 'credit', 'amount' => '100.00', 'description' => null],
                ],
            ],
            'status' => LedgerPostingStatus::Pending,
        ];
    }
}
