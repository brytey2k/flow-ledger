<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use App\Http\Inertia\Data\PaginationData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Reports/AuditTrail.
 */
final class AuditTrailProps extends Data
{
    /**
     * @param string $dateFrom
     * @param string $dateTo
     * @param string|null $action the decision filtered by
     * @param list<string> $actionTypes the decisions the filter offers (approve, reject, send_back)
     * @param list<AuditTrailRowData> $actions this page's decisions, latest first
     * @param PaginationData $pagination
     */
    public function __construct(
        public string $dateFrom,
        public string $dateTo,
        public string|null $action,
        public array $actionTypes,
        public array $actions,
        public PaginationData $pagination,
    ) {}
}
