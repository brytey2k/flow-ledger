<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\WorkflowStage;
use Spatie\LaravelData\Data;

/**
 * A stage already in a parallel group, so the stage form can warn before a save moves the group's other stages to a
 * new display order.
 */
final class WorkflowStageGroupMemberData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public int $displayOrder,
    ) {}

    public static function fromModel(WorkflowStage $stage): self
    {
        return new self(
            id: $stage->id,
            name: $stage->name,
            displayOrder: $stage->display_order,
        );
    }
}
