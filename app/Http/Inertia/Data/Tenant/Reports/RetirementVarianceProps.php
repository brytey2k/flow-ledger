<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Reports/RetirementVariance. Sums are formatted as number_format() does.
 */
final class RetirementVarianceProps extends Data
{
    /**
     * @param string $dateFrom
     * @param string $dateTo
     * @param list<OptionData> $branches the branches the user may filter by
     * @param string|null $branchId
     * @param list<RetirementVarianceRowData> $rows
     * @param string $totalDisbursed
     * @param string $totalExpended
     * @param string $netDifference disbursed less expended, with a "+" when it is not negative
     * @param int $netSign -1, 0 or 1
     */
    public function __construct(
        public string $dateFrom,
        public string $dateTo,
        public array $branches,
        public string|null $branchId,
        public array $rows,
        public string $totalDisbursed,
        public string $totalExpended,
        public string $netDifference,
        public int $netSign,
    ) {}
}
