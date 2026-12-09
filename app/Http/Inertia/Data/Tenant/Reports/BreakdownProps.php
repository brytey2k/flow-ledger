<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use App\Http\Inertia\Data\PaginationData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Reports/Breakdown: the payment requests behind a figure on another report.
 */
final class BreakdownProps extends Data
{
    /**
     * @param string $title what the list is, as the linking report named it
     * @param string $dateFrom
     * @param string $dateTo
     * @param list<BreakdownRowData> $rows this page's requests
     * @param PaginationData $pagination
     */
    public function __construct(
        public string $title,
        public string $dateFrom,
        public string $dateTo,
        public array $rows,
        public PaginationData $pagination,
    ) {}
}
