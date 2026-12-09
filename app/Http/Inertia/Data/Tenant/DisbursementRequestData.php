<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Currency;
use App\Models\Tenant\PaymentRequest;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * An approved payment request waiting on the disbursements list to be paid out.
 */
final class DisbursementRequestData extends Data
{
    public function __construct(
        public int $id,
        public string|null $staffName,
        public string|null $branchName,
        /** advance or expense */
        public string $type,
        public string $currencySymbol,
        /** The sum without its symbol: "1,650.00". */
        public string $totalAmount,
        public CarbonImmutable|null $approvedAt,
    ) {}

    public static function fromModel(PaymentRequest $request): self
    {
        /** @var Currency|null $currency */
        $currency = $request->currency;

        return new self(
            id: $request->id,
            staffName: $request->staff?->full_name,
            branchName: $request->branch?->name,
            type: $request->type,
            currencySymbol: $currency->symbol ?? '',
            totalAmount: number_format((float) $request->total_amount, 2),
            approvedAt: $request->approved_at?->toImmutable(),
        );
    }
}
