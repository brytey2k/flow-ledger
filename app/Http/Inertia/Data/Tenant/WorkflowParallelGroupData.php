<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\WorkflowParallelGroup;
use Spatie\LaravelData\Data;

/**
 * A group of a workflow template's stages that run at the same time.
 */
final class WorkflowParallelGroupData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        /** True when every stage in the group must approve; false when any one approval moves the request on. */
        public bool $requireAll,
    ) {}

    public static function fromModel(WorkflowParallelGroup $group): self
    {
        return new self(
            id: $group->id,
            name: $group->name,
            requireAll: (bool) $group->require_all,
        );
    }
}
