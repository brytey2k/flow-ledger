<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/ActivityLog/Show.
 */
final class ActivityLogShowProps extends Data
{
    public function __construct(
        public ActivityLogEntryData $entry,
        /** Every recorded property as pretty-printed JSON; null when the entry recorded none. */
        public string|null $propertiesJson,
    ) {}
}
