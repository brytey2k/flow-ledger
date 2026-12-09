<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The filters the activity log is narrowed by, as they are in the URL; null where one is not set.
 */
final class ActivityLogFiltersData extends Data
{
    public function __construct(
        public string|null $subjectType,
        public string|null $event,
        /** Part of the name or email of whoever performed the action. */
        public string|null $causer,
    ) {}
}
