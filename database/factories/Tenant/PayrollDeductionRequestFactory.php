<?php

declare(strict_types=1);

namespace Database\Factories\Tenant;

use App\Enums\Tenant\PayrollDeductionStatus;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\PayrollDeductionRequest;
use App\Models\Tenant\Staff;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PayrollDeductionRequest>
 */
class PayrollDeductionRequestFactory extends Factory
{
    protected $model = PayrollDeductionRequest::class;

    public function definition(): array
    {
        return [
            'staff_id' => Staff::factory()->state(['eazi_hr_id' => (string) Str::ulid()]),
            'payment_request_id' => PaymentRequest::factory()->advance(),
            'amount' => '500.00',
            'currency' => 'GHS',
            'installments' => 1,
            'reason' => 'Unretired advance',
            'reference' => 'PR-' . fake()->unique()->numberBetween(1, 99999),
            'status' => PayrollDeductionStatus::Queued,
        ];
    }

    public function sent(PayrollDeductionStatus $status = PayrollDeductionStatus::Pending): static
    {
        return $this->state(['status' => $status, 'sent_at' => now(), 'attempts' => 1]);
    }
}
