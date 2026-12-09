<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Reports/RequestsByStatus.
 */
final class RequestsByStatusProps extends Data
{
    /**
     * @param string $dateFrom
     * @param string $dateTo
     * @param list<RequestStatusRowData> $paymentStatuses
     * @param list<RequestStatusRowData> $retirementStatuses
     * @param int $paymentTotal how many payment requests there are
     * @param string $paymentTotalValue formatted as number_format() does
     * @param int $retirementTotal
     * @param string $retirementTotalValue
     */
    public function __construct(
        public string $dateFrom,
        public string $dateTo,
        public array $paymentStatuses,
        public array $retirementStatuses,
        public int $paymentTotal,
        public string $paymentTotalValue,
        public int $retirementTotal,
        public string $retirementTotalValue,
    ) {}
}
