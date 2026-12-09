<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\WorkflowReviewDecision;
use App\Models\Tenant\User;
use App\Models\Tenant\WorkflowReviewReferral;
use Spatie\LaravelData\Data;

/**
 * An earlier approver's answer to an advisory re-review, as the approver who asked for it sees it.
 */
final class ApprovalReferralResponseData extends Data
{
    public function __construct(
        public int $id,
        public string|null $reviewerName,
        /** confirmed or concern; null while the reviewer has not answered. */
        public string|null $decision,
        public string|null $comment,
    ) {}

    public static function fromModel(WorkflowReviewReferral $referral): self
    {
        /** @var User|null $reviewer */
        $reviewer = $referral->reviewer;
        $decision = $referral->getAttribute('decision');

        return new self(
            id: $referral->id,
            reviewerName: $reviewer?->name,
            decision: $decision instanceof WorkflowReviewDecision ? $decision->value : null,
            comment: $referral->comment === null || $referral->comment === '' ? null : (string) $referral->comment,
        );
    }
}
