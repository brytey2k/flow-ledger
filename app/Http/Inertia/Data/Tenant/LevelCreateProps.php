<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Levels/Create.
 */
final class LevelCreateProps extends Data
{
    public function __construct(
        /** The position the form suggests: one below the lowest level. */
        public int $nextPosition,
    ) {}
}
