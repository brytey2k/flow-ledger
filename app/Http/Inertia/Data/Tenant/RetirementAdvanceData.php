<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Branch;
use App\Models\Tenant\Currency;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\Staff;
use Spatie\LaravelData\Data;

/**
 * The advance (payment request) a retirement accounts for, as the retirement form's summary shows it.
 */
final class RetirementAdvanceData extends Data
{
    public function __construct(
        public int $id,
        public string|null $staffName,
        public string|null $branchName,
        public string $currencySymbol,
        /** The sum without its symbol: "1,650.00". */
        public string $totalAmount,
        /** The same sum as a number, for working out the difference while the form is filled in. */
        public float $totalAmountValue,
    ) {}

    public static function fromModel(PaymentRequest $paymentRequest): self
    {
        /** @var Staff|null $staff */
        $staff = $paymentRequest->staff;
        /** @var Branch|null $branch */
        $branch = $paymentRequest->branch;
        /** @var Currency|null $currency */
        $currency = $paymentRequest->currency;

        return new self(
            id: $paymentRequest->id,
            staffName: $staff?->full_name,
            branchName: $branch?->name,
            currencySymbol: $currency->symbol ?? '',
            totalAmount: number_format((float) $paymentRequest->total_amount, 2),
            totalAmountValue: (float) $paymentRequest->total_amount,
        );
    }
}
