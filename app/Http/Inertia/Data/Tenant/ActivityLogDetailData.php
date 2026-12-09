<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * One recorded property of an activity log entry, as the log's Details column lists it: "Reset Via: support".
 */
final class ActivityLogDetailData extends Data
{
    public function __construct(
        /** The property's name in words: `reset_via` becomes "Reset Via". */
        public string $label,
        /** The value as text; anything but a string is shown as JSON. */
        public string $value,
    ) {}
}
