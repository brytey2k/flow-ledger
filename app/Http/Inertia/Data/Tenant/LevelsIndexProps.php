<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Levels/Index.
 */
final class LevelsIndexProps extends Data
{
    /**
     * @param list<LevelData> $levels ordered by position, top first
     * @param string|null $query the search the list is filtered by
     * @param LevelAbilities $can
     */
    public function __construct(
        public array $levels,
        public string|null $query,
        public LevelAbilities $can,
    ) {}
}
