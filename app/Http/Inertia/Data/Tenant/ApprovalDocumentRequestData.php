<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\WorkflowDocumentRequestStatus;
use App\Enums\Tenant\WorkflowReviewDecision;
use App\Http\Inertia\Data\OptionData;
use App\Models\Tenant\User;
use App\Models\Tenant\WorkflowAction;
use App\Models\Tenant\WorkflowDocumentRequest;
use App\Models\Tenant\WorkflowReviewReferral;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

/**
 * The open request for more documents that holds the stage under review, as the review page's decision panel shows it.
 */
final class ApprovalDocumentRequestData extends Data
{
    /**
     * @param int $id
     * @param string $reason
     * @param string $status
     * @param bool $openedByViewer
     * @param list<OptionData> $referralActions earlier approvals whose approvers can be asked to re-review the new
     *                                          documents: the action's id and "approver — stage"; empty unless the viewer opened the request and its
     *                                          documents are in
     * @param list<ApprovalReferralResponseData> $referrals the re-reviews asked for, with their answers
     * @param bool $hasPendingReferrals
     * @param bool $hasConcern
     */
    public function __construct(
        public int $id,
        public string $reason,
        /** awaiting_uploads, submitted, awaiting_re_review, resolved or cancelled */
        public string $status,
        /** Whether the viewer is the approver who asked for the documents, and so decides what happens next. */
        public bool $openedByViewer,
        public array $referralActions,
        public array $referrals,
        /** Whether some re-reviewer has yet to answer. */
        public bool $hasPendingReferrals,
        /** Whether some re-reviewer raised a concern, which must be resolved before the review resumes. */
        public bool $hasConcern,
    ) {}

    /**
     * @param WorkflowDocumentRequest $documentRequest
     * @param User $viewer
     * @param Collection<int, WorkflowAction> $eligibleReferralActions
     */
    public static function fromModel(WorkflowDocumentRequest $documentRequest, User $viewer, Collection $eligibleReferralActions): self
    {
        /** @var Collection<int, WorkflowReviewReferral> $referrals */
        $referrals = $documentRequest->referrals;
        $openedByViewer = $documentRequest->opened_by_user_id === $viewer->id;

        return new self(
            id: $documentRequest->id,
            reason: (string) $documentRequest->reason,
            status: $documentRequest->status->value,
            openedByViewer: $openedByViewer,
            referralActions: $openedByViewer && $documentRequest->status === WorkflowDocumentRequestStatus::Submitted
                ? array_values($eligibleReferralActions
                    ->map(fn(WorkflowAction $action): OptionData => new OptionData(
                        value: (string) $action->id,
                        label: sprintf('%s — %s', $action->user?->name, $action->instanceStage?->stage?->name),
                    ))
                    ->all())
                : [],
            referrals: array_values($referrals->map(ApprovalReferralResponseData::fromModel(...))->all()),
            hasPendingReferrals: $referrals->contains(fn(WorkflowReviewReferral $referral): bool => $referral->responded_at === null),
            hasConcern: $referrals->contains(fn(WorkflowReviewReferral $referral): bool => $referral->getAttribute('decision') === WorkflowReviewDecision::Concern),
        );
    }
}
