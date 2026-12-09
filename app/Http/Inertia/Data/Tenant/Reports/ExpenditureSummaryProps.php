<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Reports/ExpenditureSummary.
 */
final class ExpenditureSummaryProps extends Data
{
    /**
     * @param string $dateFrom
     * @param string $dateTo
     * @param string $groupBy department, branch or cost_code
     * @param string|null $type the request type filtered by, or null for every type
     * @param list<ReportSpendRowData> $rows
     * @param int $totalCount
     * @param string $grandTotal formatted as number_format() does
     */
    public function __construct(
        public string $dateFrom,
        public string $dateTo,
        public string $groupBy,
        public string|null $type,
        public array $rows,
        public int $totalCount,
        public string $grandTotal,
    ) {}
}
