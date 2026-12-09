<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Branches/Index.
 */
final class BranchesIndexProps extends Data
{
    /**
     * @param list<BranchData> $branches ordered by position, each with its level, parent and children count
     * @param list<OptionData> $levels the level filter's choices, by position
     * @param string|null $query the search the list is filtered by
     * @param int|null $levelId the level the list is filtered by
     * @param BranchAbilities $can
     */
    public function __construct(
        public array $branches,
        public array $levels,
        public string|null $query,
        public int|null $levelId,
        public BranchAbilities $can,
    ) {}
}
