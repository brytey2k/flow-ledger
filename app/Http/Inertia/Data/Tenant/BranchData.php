<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Branch;
use Spatie\LaravelData\Data;

/**
 * A branch as the Branches pages show it.
 */
final class BranchData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string|null $code,
        public int $levelId,
        /** The level's name; null where the page does not show it. */
        public string|null $levelName,
        public int|null $currencyId,
        /** The branch it sits under; null for a root branch. */
        public int|null $parentId,
        /** The parent's name; null for a root branch, or where the page does not show it. */
        public string|null $parentName,
        /** How many branches sit directly under it; null where the page does not show it. */
        public int|null $childrenCount,
    ) {}

    public static function fromModel(Branch $branch): self
    {
        $childrenCount = $branch->getAttribute('children_count');
        $parent = $branch->relationLoaded('parent') ? $branch->getRelation('parent') : null;

        return new self(
            id: $branch->id,
            name: $branch->name,
            code: $branch->code,
            levelId: $branch->level_id,
            levelName: $branch->relationLoaded('level') ? $branch->level->name : null,
            currencyId: $branch->currency_id,
            parentId: $branch->parent_id,
            parentName: $parent instanceof Branch ? $parent->name : null,
            childrenCount: is_numeric($childrenCount) ? (int) $childrenCount : null,
        );
    }
}
