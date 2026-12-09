<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\PaymentRequest;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A payment request as a row of the requests list.
 */
final class PaymentRequestListItemData extends Data
{
    public function __construct(
        public int $id,
        public string|null $staffName,
        public string|null $branchName,
        /** advance or expense */
        public string $type,
        public string|null $currencySymbol,
        /** The total, formatted as the server words money: "1,234.50". */
        public string $totalAmount,
        /** draft, in_workflow, approved, disbursed, retired, sent_back, cancelled or denied */
        public string $status,
        public CarbonImmutable|null $createdAt,
        /** Whether the viewer can start retiring it from the list: their own disbursed advance with no retirement under way. */
        public bool $canRetire,
    ) {}

    public static function fromModel(PaymentRequest $paymentRequest, bool $canRetire): self
    {
        return new self(
            id: $paymentRequest->id,
            staffName: $paymentRequest->staff?->full_name,
            branchName: $paymentRequest->branch?->name,
            type: $paymentRequest->type,
            currencySymbol: $paymentRequest->currency?->symbol,
            totalAmount: number_format((float) $paymentRequest->total_amount, 2),
            status: $paymentRequest->status,
            createdAt: $paymentRequest->created_at?->toImmutable(),
            canRetire: $canRetire,
        );
    }
}
