<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\PaymentRequestItem;
use Spatie\LaravelData\Data;

/**
 * A line item as the request form fills it in.
 */
final class PaymentRequestFormItemData extends Data
{
    public function __construct(
        public string $description,
        /** The amount as stored, to two places without grouping: "1234.50". */
        public string $amount,
        public int|null $costCodeId,
        public string|null $receiptNumber,
    ) {}

    public static function fromModel(PaymentRequestItem $item): self
    {
        return new self(
            description: $item->description,
            amount: (string) $item->amount,
            costCodeId: $item->cost_code_id,
            receiptNumber: $item->receipt_number,
        );
    }
}
