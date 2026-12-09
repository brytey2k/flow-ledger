<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Currency;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\RetirementRequest;
use App\Models\Tenant\Staff;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A retirement on the retirements list.
 */
final class RetirementListItemData extends Data
{
    public function __construct(
        public int $id,
        /** The advance (payment request) being retired. */
        public int $paymentRequestId,
        public string|null $staffName,
        public string $currencySymbol,
        /** The sum without its symbol: "1,650.00". */
        public string $totalAmountExpended,
        /** The difference without its symbol: "150.00". */
        public string $differenceAmount,
        /** pay_to_staff, refund_to_company or nil; null before the first save worked it out */
        public string|null $differenceType,
        /** draft, in_workflow, approved, settled, sent_back or cancelled */
        public string $status,
        public CarbonImmutable|null $createdAt,
    ) {}

    public static function fromModel(RetirementRequest $retirement): self
    {
        /** @var PaymentRequest $paymentRequest */
        $paymentRequest = $retirement->paymentRequest;
        /** @var Staff|null $staff */
        $staff = $paymentRequest->staff;
        /** @var Currency|null $currency */
        $currency = $paymentRequest->currency;

        return new self(
            id: $retirement->id,
            paymentRequestId: $paymentRequest->id,
            staffName: $staff?->full_name,
            currencySymbol: $currency->symbol ?? '',
            totalAmountExpended: number_format((float) $retirement->total_amount_expended, 2),
            differenceAmount: number_format((float) $retirement->difference_amount, 2),
            differenceType: $retirement->difference_type,
            status: $retirement->status,
            createdAt: $retirement->created_at?->toImmutable(),
        );
    }
}
