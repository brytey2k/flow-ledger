<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Reports/SendBackRate.
 */
final class SendBackRateProps extends Data
{
    /**
     * @param string $dateFrom
     * @param string $dateTo
     * @param list<SendBackRateRowData> $rows most send-backs first
     */
    public function __construct(
        public string $dateFrom,
        public string $dateTo,
        public array $rows,
    ) {}
}
