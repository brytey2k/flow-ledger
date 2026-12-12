<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\PayrollDeductionRequest;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * An advance's latest request to be recovered through eazi-hr's payroll, as its page shows it.
 */
final class PayrollDeductionData extends Data
{
    public function __construct(
        public string $externalId,
        /** queued, pending, accepted, recovering, recovered, rejected or failed */
        public string $status,
        /** "850.00" */
        public string $amount,
        public string $currency,
        public int $installments,
        public string $reason,
        public string $reference,
        /** "850.00" */
        public string $recoveredAmount,
        public string|null $rejectionReason,
        /** Why the last send or status check went wrong, while the request is not yet settled. */
        public string|null $lastError,
        public string|null $requestedBy,
        public CarbonImmutable|null $sentAt,
        public CarbonImmutable|null $createdAt,
    ) {}

    public static function fromModel(PayrollDeductionRequest $deduction): self
    {
        return new self(
            externalId: $deduction->external_id,
            status: $deduction->status->value,
            amount: Money::of($deduction->amount),
            currency: $deduction->currency,
            installments: $deduction->installments,
            reason: $deduction->reason,
            reference: $deduction->reference,
            recoveredAmount: Money::of($deduction->recovered_amount),
            rejectionReason: $deduction->rejection_reason,
            lastError: $deduction->status->isOpen() || $deduction->status->value === 'failed' ? $deduction->last_error : null,
            requestedBy: $deduction->requestedBy?->name,
            sentAt: $deduction->sent_at?->toImmutable(),
            createdAt: $deduction->created_at?->toImmutable(),
        );
    }
}
