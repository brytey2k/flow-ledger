<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Approvals/Show.
 */
final class ApprovalShowProps extends Data
{
    /**
     * @param ApprovalRequestData $request
     * @param ApprovalStageData $stage
     * @param list<ApprovalActionData> $actions decisions already taken on this stage
     * @param list<ApprovalProgressStageData> $progress every stage of the request's workflow, in order
     * @param ApprovalDocumentRequestData|null $documentRequest the open document request holding the stage, if any
     * @param ApprovalAbilities $can
     */
    public function __construct(
        public ApprovalRequestData $request,
        public ApprovalStageData $stage,
        public array $actions,
        public array $progress,
        public ApprovalDocumentRequestData|null $documentRequest,
        public ApprovalAbilities $can,
    ) {}
}
