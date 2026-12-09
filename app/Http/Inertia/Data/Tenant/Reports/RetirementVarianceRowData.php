<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * An approved retirement: what was disbursed against what was spent. Sums are formatted as number_format() does.
 */
final class RetirementVarianceRowData extends Data
{
    public function __construct(
        public int $paymentRequestId,
        public string|null $staffName,
        public string|null $branchName,
        public string|null $currencyCode,
        public string $disbursed,
        public string $expended,
        /** Disbursed less expended, with a "+" when it is not negative. */
        public string $variance,
        /** -1, 0 or 1: whether the variance is below, at or above zero. */
        public int $varianceSign,
        /** refund_to_company, pay_to_staff or nil */
        public string|null $differenceType,
        public CarbonImmutable|null $approvedAt,
    ) {}
}
