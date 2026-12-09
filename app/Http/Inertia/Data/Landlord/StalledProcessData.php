<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * A background process the platform overview warns about because it has not checked in lately.
 */
final class StalledProcessData extends Data
{
    public function __construct(
        /** `scheduler` or `queue`. */
        public string $process,
        /** When it last checked in, as "2 hours ago"; null if it never has. */
        public string|null $lastSeenAgo,
    ) {}
}
