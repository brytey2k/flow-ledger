<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * What the viewer may do on a payment request's page, decided by the controller with the same checks the routes make,
 * so the page only offers what will be allowed.
 */
final class PaymentRequestShowAbilities extends Data
{
    public function __construct(
        /** Whether the viewer made the request: only they submit, edit, resubmit, cancel or upload to it. */
        public bool $isOwner,
        /** Whether the viewer holds `delete payment request`, for deleting a draft. */
        public bool $deleteDraft,
        /** The active stage the viewer may act on, linked from "Review & Approve"; null when there is none. */
        public int|null $reviewStageId,
        /** Whether the viewer holds `disburse requests`. */
        public bool $disburseRequests,
        /** Whether the viewer may pay this request out: not one they submitted or approved. */
        public bool $disburse,
        /** Whether the viewer holds `create retirement request`. */
        public bool $createRetirement,
        /** Whether a document request holds the workflow; cancelling and declining wait until it is settled. */
        public bool $hasOpenDocumentRequest,
        /** Whether to warn that source documents are required before submitting an expense. */
        public bool $sourceDocumentsRequired,
        public WorkflowStageAbilities $workflowStages,
    ) {}
}
