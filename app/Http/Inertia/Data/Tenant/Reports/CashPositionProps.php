<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Reports/CashPosition.
 */
final class CashPositionProps extends Data
{
    /**
     * @param string $dateFrom
     * @param string $dateTo
     * @param list<CashPositionCashbookData> $cashbooks
     */
    public function __construct(
        public string $dateFrom,
        public string $dateTo,
        public array $cashbooks,
    ) {}
}
