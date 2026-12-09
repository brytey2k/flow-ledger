<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Reports/CashCount.
 */
final class CashCountReportProps extends Data
{
    /**
     * @param string $dateFrom
     * @param string $dateTo
     * @param list<OptionData> $branches the branches the user may filter by
     * @param string|null $branchId
     * @param list<CashCountReportRowData> $rows
     * @param int $totalCounts
     * @param int $withDiscrepancy how many counts were off by more than a cent
     * @param float $netDifference the counts' differences added up
     * @param string $netDifferenceFormatted formatted as number_format() does
     */
    public function __construct(
        public string $dateFrom,
        public string $dateTo,
        public array $branches,
        public string|null $branchId,
        public array $rows,
        public int $totalCounts,
        public int $withDiscrepancy,
        public float $netDifference,
        public string $netDifferenceFormatted,
    ) {}
}
