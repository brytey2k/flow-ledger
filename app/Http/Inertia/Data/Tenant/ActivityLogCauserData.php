<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * Who performed a logged action.
 */
final class ActivityLogCauserData extends Data
{
    public function __construct(
        public string $name,
        public string|null $email,
    ) {}
}
