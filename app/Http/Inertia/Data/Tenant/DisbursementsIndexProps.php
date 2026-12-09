<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\PaginationData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Disbursements/Index.
 */
final class DisbursementsIndexProps extends Data
{
    /**
     * @param list<DisbursementRequestData> $requests this page's approved requests the user may pay out, oldest approval first
     * @param PaginationData $pagination
     * @param list<DisbursementCashPositionData> $cashPositions one per cashbook in the user's branches
     * @param list<OptionData> $branches the user's branches, by name, for the branch filter
     * @param DisbursementFiltersData $filters
     */
    public function __construct(
        public array $requests,
        public PaginationData $pagination,
        public array $cashPositions,
        public array $branches,
        public DisbursementFiltersData $filters,
    ) {}
}
