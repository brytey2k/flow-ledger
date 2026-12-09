<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Currency;
use App\Models\Tenant\PaymentRequest;
use Spatie\LaravelData\Data;

/**
 * The advance a retirement under review accounts for.
 */
final class ApprovalRetiredRequestData extends Data
{
    public function __construct(
        public int $id,
        public string $currencySymbol,
        /** Without the symbol: "1,650.00". */
        public string $totalAmount,
    ) {}

    public static function fromModel(PaymentRequest $request): self
    {
        /** @var Currency|null $currency */
        $currency = $request->currency;

        return new self(
            id: $request->id,
            currencySymbol: $currency->symbol ?? '',
            totalAmount: number_format((float) $request->total_amount, 2),
        );
    }
}
