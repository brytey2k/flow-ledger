<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use App\Models\Tenant\PaymentRequest;
use Spatie\LaravelData\Data;

/**
 * A payment request on a report's breakdown page.
 */
final class BreakdownRowData extends Data
{
    public function __construct(
        public int $id,
        public string|null $staffName,
        public string|null $departmentName,
        public string|null $branchName,
        /** advance or expense */
        public string $type,
        public string $currencySymbol,
        /** Formatted as number_format() does. */
        public string $amount,
        public string $status,
        /** When it was disbursed, else last changed, else created: "09 Dec 2026". */
        public string|null $date,
        public string $showUrl,
    ) {}

    public static function fromModel(PaymentRequest $request): self
    {
        $date = $request->disbursed_at ?? $request->updated_at ?? $request->created_at;

        return new self(
            id: $request->id,
            staffName: $request->staff?->full_name,
            departmentName: $request->staff?->department?->name,
            branchName: $request->branch?->name,
            type: $request->type,
            currencySymbol: $request->currency->symbol ?? '',
            amount: number_format((float) $request->total_amount, 2),
            status: $request->status,
            date: $date?->translatedFormat('d M Y'),
            showUrl: route('payment-requests.show', $request),
        );
    }
}
