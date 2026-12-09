<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Levels/Edit.
 */
final class LevelEditProps extends Data
{
    public function __construct(
        public LevelData $level,
        public LevelAbilities $can,
    ) {}
}
