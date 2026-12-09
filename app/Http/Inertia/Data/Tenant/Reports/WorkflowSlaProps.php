<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Reports/WorkflowSla.
 */
final class WorkflowSlaProps extends Data
{
    /**
     * @param string $dateFrom
     * @param string $dateTo
     * @param int $slaDays the target, in days
     * @param string|null $type the request type filtered by
     * @param float $complianceRate the percentage approved within the target, rounded to one place
     * @param float $avgDays the average days to approval, rounded to one place
     * @param int $total
     * @param int $compliantCount
     * @param list<WorkflowSlaRowData> $requests
     */
    public function __construct(
        public string $dateFrom,
        public string $dateTo,
        public int $slaDays,
        public string|null $type,
        public float $complianceRate,
        public float $avgDays,
        public int $total,
        public int $compliantCount,
        public array $requests,
    ) {}
}
