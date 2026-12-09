<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Level;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A level of the organisation's hierarchy as the Levels pages show it.
 */
final class LevelData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        /** Where the level sits in the hierarchy, 1 being the top. */
        public int $position,
        /** How many branches sit at this level; null where the page does not show it. */
        public int|null $branchesCount,
        public CarbonImmutable|null $createdAt,
    ) {}

    public static function fromModel(Level $level): self
    {
        $branchesCount = $level->getAttribute('branches_count');

        return new self(
            id: $level->id,
            name: $level->name,
            position: $level->position,
            branchesCount: is_numeric($branchesCount) ? (int) $branchesCount : null,
            createdAt: $level->created_at?->toImmutable(),
        );
    }
}
