<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The user's own requests, as the dashboard's "My workload" card counts them.
 */
final class DashboardWorkloadData extends Data
{
    public function __construct(
        public int $draftRequests,
        public int $inWorkflowRequests,
        public int $draftRetirements,
    ) {}

    /**
     * @param array{my_draft_requests: int, my_in_workflow_requests: int, my_draft_retirements: int} $personal
     */
    public static function fromPayload(array $personal): self
    {
        return new self(
            draftRequests: $personal['my_draft_requests'],
            inWorkflowRequests: $personal['my_in_workflow_requests'],
            draftRetirements: $personal['my_draft_retirements'],
        );
    }
}
