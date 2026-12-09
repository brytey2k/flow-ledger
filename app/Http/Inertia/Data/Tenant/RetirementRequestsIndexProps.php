<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\PaginationData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/RetirementRequests/Index.
 */
final class RetirementRequestsIndexProps extends Data
{
    /**
     * @param list<RetirementListItemData> $retirements this page's retirements in the user's branches, newest first
     * @param PaginationData $pagination
     * @param RetirementFiltersData $filters
     */
    public function __construct(
        public array $retirements,
        public PaginationData $pagination,
        public RetirementFiltersData $filters,
    ) {}
}
