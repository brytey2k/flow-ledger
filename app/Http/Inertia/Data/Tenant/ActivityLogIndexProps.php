<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\PaginationData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/ActivityLog/Index.
 */
final class ActivityLogIndexProps extends Data
{
    /**
     * @param list<ActivityLogEntryData> $entries the page's entries, newest first
     * @param PaginationData $pagination
     * @param list<OptionData> $subjectTypes the kinds of record the list can be narrowed to
     * @param ActivityLogFiltersData $filters
     */
    public function __construct(
        public array $entries,
        public PaginationData $pagination,
        public array $subjectTypes,
        public ActivityLogFiltersData $filters,
    ) {}
}
