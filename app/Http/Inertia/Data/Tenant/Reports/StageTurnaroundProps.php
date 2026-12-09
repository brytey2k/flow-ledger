<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Reports/ApprovalTurnaround and Tenant/Reports/RetirementTurnaround.
 */
final class StageTurnaroundProps extends Data
{
    /**
     * @param string $dateFrom
     * @param string $dateTo
     * @param list<StageTurnaroundData> $stages slowest on average first
     */
    public function __construct(
        public string $dateFrom,
        public string $dateTo,
        public array $stages,
    ) {}
}
