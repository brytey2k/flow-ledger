<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Reports/DeniedCancelled.
 */
final class DeniedCancelledProps extends Data
{
    /**
     * @param string $dateFrom
     * @param string $dateTo
     * @param list<OptionData> $branches the branches the user may filter by
     * @param string|null $branchId
     * @param string|null $type the request type filtered by
     * @param int $deniedCount
     * @param int $cancelledCount
     * @param list<DeniedCancelledBranchData> $groups
     * @param int $groupCount how many branch, type and status rows there are
     * @param int $totalCount
     * @param string $totalValue formatted as number_format() does
     */
    public function __construct(
        public string $dateFrom,
        public string $dateTo,
        public array $branches,
        public string|null $branchId,
        public string|null $type,
        public int $deniedCount,
        public int $cancelledCount,
        public array $groups,
        public int $groupCount,
        public int $totalCount,
        public string $totalValue,
    ) {}
}
