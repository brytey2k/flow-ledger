<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Positions/Index.
 */
final class PositionsIndexProps extends Data
{
    /**
     * @param list<PositionData> $positions ordered by name
     * @param string|null $query the search the list is filtered by
     * @param PositionAbilities $can
     */
    public function __construct(
        public array $positions,
        public string|null $query,
        public PositionAbilities $can,
    ) {}
}
