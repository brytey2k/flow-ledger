<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Reports/SpendTrend.
 */
final class SpendTrendProps extends Data
{
    /**
     * @param int $year
     * @param list<int> $years the years with disbursements, latest first (this year when there are none)
     * @param string|null $type the request type filtered by
     * @param list<SpendTrendMonthData> $months the months with spend, in order
     * @param int $yearCount
     * @param string $yearTotal formatted as number_format() does
     */
    public function __construct(
        public int $year,
        public array $years,
        public string|null $type,
        public array $months,
        public int $yearCount,
        public string $yearTotal,
    ) {}
}
