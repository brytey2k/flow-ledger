<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\RetirementRequestItem;
use Spatie\LaravelData\Data;

/**
 * A saved expenditure line, as the edit form fills its row in.
 */
final class RetirementFormItemData extends Data
{
    public function __construct(
        public string $description,
        public int|null $costCodeId,
        /** As stored: "500.00". */
        public string $amount,
        public string|null $receiptNumber,
    ) {}

    public static function fromModel(RetirementRequestItem $item): self
    {
        return new self(
            description: $item->description,
            costCodeId: $item->cost_code_id,
            amount: (string) $item->amount,
            receiptNumber: $item->receipt_number,
        );
    }
}
