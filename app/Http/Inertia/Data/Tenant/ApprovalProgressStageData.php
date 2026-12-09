<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\WorkflowInstanceStage;
use App\Models\Tenant\WorkflowStage;
use Spatie\LaravelData\Data;

/**
 * A stage of the request's workflow in the review page's progress list.
 */
final class ApprovalProgressStageData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        /** pending, active, approved, rejected, sent_back, skipped, cancelled or blocked */
        public string $status,
        /** Whether this is the stage under review. */
        public bool $isCurrent,
    ) {}

    public static function fromModel(WorkflowInstanceStage $instanceStage, WorkflowInstanceStage $current): self
    {
        /** @var WorkflowStage $stage */
        $stage = $instanceStage->stage;

        return new self(
            id: $instanceStage->id,
            name: $stage->name,
            status: $instanceStage->status,
            isCurrent: $instanceStage->id === $current->id,
        );
    }
}
