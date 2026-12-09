<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use App\Models\Tenant\Branch;
use App\Models\Tenant\RetirementRequest;
use App\Models\Tenant\Staff;
use App\Models\Tenant\WorkflowInstanceStage;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A workflow stage still waiting on its approvers.
 */
final class PendingStageRowData extends Data
{
    public function __construct(
        public int $id,
        /** The id of the request waiting at the stage. */
        public int|null $requestId,
        public bool $isRetirement,
        /** The payment request's type (advance, expense); null for a retirement. */
        public string|null $requestType,
        public string|null $staffName,
        public string|null $branchName,
        public string|null $stageName,
        public CarbonImmutable|null $startedAt,
        /** Whole days it has waited. */
        public int $days,
        /** The aging bucket's key: 0_3, 4_7, 8_14 or 15_plus. */
        public string $bucket,
    ) {}

    public static function fromRow(WorkflowInstanceStage $stage, int $days, string $bucket): self
    {
        $workflowable = $stage->instance?->workflowable;
        $isRetirement = $workflowable instanceof RetirementRequest;
        $requestId = $workflowable?->getKey();
        $type = $workflowable?->getAttribute('type');
        $staff = $workflowable?->getAttribute('staff');
        $branch = $workflowable?->getAttribute('branch');
        $staffName = $staff instanceof Staff ? $staff->full_name : null;
        $branchName = $branch instanceof Branch ? $branch->name : null;

        return new self(
            id: $stage->id,
            requestId: is_numeric($requestId) ? (int) $requestId : null,
            isRetirement: $isRetirement,
            requestType: ! $isRetirement && is_string($type) ? $type : null,
            staffName: $staffName,
            branchName: $branchName,
            stageName: $stage->stage?->name,
            startedAt: $stage->started_at->toImmutable(),
            days: $days,
            bucket: $bucket,
        );
    }
}
