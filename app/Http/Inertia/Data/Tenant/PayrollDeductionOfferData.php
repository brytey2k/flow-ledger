<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The "Recover through payroll" form's starting values, offered on an advance the viewer may send to payroll now.
 */
final class PayrollDeductionOfferData extends Data
{
    public function __construct(
        /** The most that may be recovered, "850.00": the advance less what earlier requests recovered. */
        public string $amount,
        public string $reason,
        /** The day the advance should have been retired by, "2026-11-30". */
        public string $retirementDueOn,
    ) {}
}
