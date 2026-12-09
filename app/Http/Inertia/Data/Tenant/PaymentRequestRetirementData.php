<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\RetirementRequest;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A retirement of an advance, as the advance's page lists it.
 */
final class PaymentRequestRetirementData extends Data
{
    public function __construct(
        public int $id,
        /** When it was submitted, or created if it has not been. */
        public CarbonImmutable|null $date,
        /** draft, in_workflow, approved, settled, sent_back or cancelled */
        public string $status,
        /** Formatted as the server words money: "1,234.50". */
        public string $amountExpended,
        public string $differenceAmount,
        /** refund_to_company, pay_to_staff or nil */
        public string|null $differenceType,
    ) {}

    public static function fromModel(RetirementRequest $retirement): self
    {
        return new self(
            id: $retirement->id,
            date: ($retirement->submitted_at ?? $retirement->created_at)?->toImmutable(),
            status: $retirement->status,
            amountExpended: number_format((float) $retirement->total_amount_expended, 2),
            differenceAmount: number_format((float) $retirement->difference_amount, 2),
            differenceType: $retirement->difference_type,
        );
    }
}
