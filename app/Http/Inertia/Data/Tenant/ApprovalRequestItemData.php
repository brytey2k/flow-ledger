<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\CostCode;
use App\Models\Tenant\PaymentRequestItem;
use App\Models\Tenant\RetirementRequestItem;
use Spatie\LaravelData\Data;

/**
 * A line of the request under review.
 */
final class ApprovalRequestItemData extends Data
{
    public function __construct(
        public string $description,
        public string|null $costCode,
        public string|null $costCodeName,
        /** Without the currency's symbol: "1,650.00". */
        public string $amount,
    ) {}

    public static function fromModel(PaymentRequestItem|RetirementRequestItem $item): self
    {
        /** @var CostCode|null $costCode */
        $costCode = $item->costCode;

        return new self(
            description: (string) $item->description,
            costCode: $costCode?->code,
            costCodeName: $costCode?->name,
            amount: number_format((float) $item->amount, 2),
        );
    }
}
