<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use App\Models\Tenant\PaymentRequest;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A disbursed advance with no approved retirement yet.
 */
final class OutstandingAdvanceRowData extends Data
{
    public function __construct(
        public int $id,
        public string|null $staffName,
        public string|null $branchName,
        public string|null $departmentName,
        public string $currencySymbol,
        /** The advance, formatted as number_format() does. */
        public string $amount,
        public CarbonImmutable|null $disbursedAt,
        /** Whole days since it was disbursed. */
        public int $days,
        /** The aging bucket's key: 0_30, 31_60 or 61_plus. */
        public string $bucket,
    ) {}

    public static function fromRow(PaymentRequest $request, int $days, string $bucket): self
    {
        return new self(
            id: $request->id,
            staffName: $request->staff?->full_name,
            branchName: $request->branch?->name,
            departmentName: $request->staff?->department?->name,
            currencySymbol: $request->currency->symbol ?? '',
            amount: number_format((float) $request->total_amount, 2),
            disbursedAt: $request->disbursed_at?->toImmutable(),
            days: $days,
            bucket: $bucket,
        );
    }
}
