<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use App\Models\Tenant\WorkflowAction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

/**
 * One workflow decision on the Audit Trail.
 */
final class AuditTrailRowData extends Data
{
    public function __construct(
        public int $id,
        /** The id of the request the decision was on. */
        public int|null $requestId,
        public string|null $stageName,
        public string|null $userName,
        /** approve, reject or send_back */
        public string $action,
        /** The approver's comment, cut to 80 characters as the page shows it. */
        public string|null $comment,
        public CarbonImmutable|null $createdAt,
    ) {}

    public static function fromModel(WorkflowAction $action): self
    {
        $requestId = $action->instanceStage?->instance?->workflowable?->getKey();

        return new self(
            id: $action->id,
            requestId: is_numeric($requestId) ? (int) $requestId : null,
            stageName: $action->instanceStage?->stage?->name,
            userName: $action->user?->name,
            action: $action->action,
            comment: $action->comment ? Str::limit($action->comment, 80) : null,
            createdAt: $action->created_at?->toImmutable(),
        );
    }
}
