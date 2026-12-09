<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Branch;
use App\Models\Tenant\Currency;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\RetirementRequest;
use App\Models\Tenant\Staff;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A retirement as its own page shows it, with the advance it accounts for.
 */
final class RetirementDetailData extends Data
{
    public function __construct(
        public int $id,
        /** draft, in_workflow, approved, settled, sent_back or cancelled */
        public string $status,
        /** The advance (payment request) being retired. */
        public int $paymentRequestId,
        public string|null $staffName,
        public string|null $branchName,
        public string $currencySymbol,
        /** The advance's sum without its symbol: "1,650.00". */
        public string $advanceAmount,
        /** "1,650.00" */
        public string $totalAmountExpended,
        /** "150.00" */
        public string $differenceAmount,
        /** pay_to_staff, refund_to_company or nil; null before the first save worked it out */
        public string|null $differenceType,
        public string|null $notes,
        /** Whether it was saved as "nothing was spent", with no expenditure lines. */
        public bool $noMoneySpent,
        public CarbonImmutable|null $submittedAt,
        public CarbonImmutable|null $approvedAt,
        public CarbonImmutable|null $settledAt,
        public string|null $settlementNotes,
    ) {}

    public static function fromModel(RetirementRequest $retirement): self
    {
        /** @var PaymentRequest $paymentRequest */
        $paymentRequest = $retirement->paymentRequest;
        /** @var Staff|null $staff */
        $staff = $paymentRequest->staff;
        /** @var Branch|null $branch */
        $branch = $paymentRequest->branch;
        /** @var Currency|null $currency */
        $currency = $paymentRequest->currency;

        return new self(
            id: $retirement->id,
            status: $retirement->status,
            paymentRequestId: $paymentRequest->id,
            staffName: $staff?->full_name,
            branchName: $branch?->name,
            currencySymbol: $currency->symbol ?? '',
            advanceAmount: number_format((float) $paymentRequest->total_amount, 2),
            totalAmountExpended: number_format((float) $retirement->total_amount_expended, 2),
            differenceAmount: number_format((float) $retirement->difference_amount, 2),
            differenceType: $retirement->difference_type,
            notes: $retirement->notes,
            noMoneySpent: $retirement->no_money_spent,
            submittedAt: $retirement->submitted_at?->toImmutable(),
            approvedAt: $retirement->approved_at?->toImmutable(),
            settledAt: $retirement->settled_at?->toImmutable(),
            settlementNotes: $retirement->settlement_notes,
        );
    }
}
