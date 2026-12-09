<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\PaymentRequestItem;
use Spatie\LaravelData\Data;

/**
 * A line item of a payment request as its page lists it.
 */
final class PaymentRequestItemData extends Data
{
    public function __construct(
        public string $description,
        public string|null $costCode,
        public string|null $costCodeName,
        public string|null $receiptNumber,
        /** Formatted as the server words money: "1,234.50". */
        public string $amount,
    ) {}

    public static function fromModel(PaymentRequestItem $item): self
    {
        return new self(
            description: $item->description,
            costCode: $item->costCode?->code,
            costCodeName: $item->costCode?->name,
            receiptNumber: $item->receipt_number,
            amount: number_format((float) $item->amount, 2),
        );
    }
}
