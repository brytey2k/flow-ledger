<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\WorkflowParallelGroup;
use Spatie\LaravelData\Data;

/**
 * A parallel group the stage form offers, with the stages already in it.
 */
final class WorkflowStageGroupOptionData extends Data
{
    /**
     * @param int $id
     * @param string $name
     * @param bool $requireAll
     * @param list<WorkflowStageGroupMemberData> $stages
     */
    public function __construct(
        public int $id,
        public string $name,
        public bool $requireAll,
        public array $stages,
    ) {}

    public static function fromModel(WorkflowParallelGroup $group): self
    {
        return new self(
            id: $group->id,
            name: $group->name,
            requireAll: (bool) $group->require_all,
            stages: array_values($group->stages->map(WorkflowStageGroupMemberData::fromModel(...))->all()),
        );
    }
}
