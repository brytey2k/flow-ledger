<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\RetirementRequest;
use App\Models\Tenant\WorkflowReviewReferral;
use Spatie\LaravelData\Data;

/**
 * An advisory re-review of a request's new documents that waits on the user, an approver of an earlier stage.
 */
final class ApprovalReferralData extends Data
{
    public function __construct(
        public int $id,
        public int $requestId,
        /** The request's own page, where its documents are. */
        public string $requestUrl,
        /** The stage the user approved before the documents were asked for. */
        public string|null $priorStageName,
    ) {}

    public static function fromModel(WorkflowReviewReferral $referral): self
    {
        /** @var PaymentRequest|RetirementRequest $request */
        $request = $referral->documentRequest?->instance?->workflowable;

        return new self(
            id: $referral->id,
            requestId: $request->id,
            requestUrl: $request instanceof RetirementRequest
                ? route('retirement-requests.show', $request)
                : route('payment-requests.show', $request),
            priorStageName: $referral->referredStage?->stage?->name,
        );
    }
}
