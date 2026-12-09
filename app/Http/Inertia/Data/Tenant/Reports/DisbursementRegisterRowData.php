<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use App\Models\Tenant\PaymentRequest;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A disbursed payment on the Disbursement Register.
 */
final class DisbursementRegisterRowData extends Data
{
    public function __construct(
        public int $id,
        public string|null $staffName,
        public string|null $branchName,
        /** advance or expense */
        public string $type,
        public string $currencySymbol,
        /** Formatted as number_format() does. */
        public string $amount,
        /** The payment method's value (cash, bank_transfer, ...). */
        public string|null $method,
        public string|null $reference,
        public string|null $disbursedBy,
        public CarbonImmutable|null $disbursedAt,
    ) {}

    public static function fromModel(PaymentRequest $request): self
    {
        return new self(
            id: $request->id,
            staffName: $request->staff?->full_name,
            branchName: $request->branch?->name,
            type: $request->type,
            currencySymbol: $request->currency->symbol ?? '',
            amount: number_format((float) $request->total_amount, 2),
            method: $request->disbursement_method?->value,
            reference: $request->disbursement_reference,
            disbursedBy: $request->disbursedBy?->name,
            disbursedAt: $request->disbursed_at?->toImmutable(),
        );
    }
}
