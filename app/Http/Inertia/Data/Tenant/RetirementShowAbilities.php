<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * What the viewer may do on a retirement's page, decided on the server so the page only offers what the routes allow.
 */
final class RetirementShowAbilities extends Data
{
    public function __construct(
        /** Whether the viewer is the staff member the advance was paid to: only they edit, submit, resubmit, cancel or upload. */
        public bool $isOwner,
        /** The active stage the viewer may review, for the "Review & Approve" link; null when there is none. */
        public int|null $reviewStageId,
        /** Whether the viewer may upload files: `create retirement request`, the owner, and the retirement still editable. */
        public bool $uploadAttachments,
        /** `settle retirements` */
        public bool $settle,
        /** Whether an approver has asked for more documents and not had them yet; cancelling waits until then. */
        public bool $hasOpenDocumentRequest,
        public WorkflowStageAbilities $workflowStages,
    ) {}
}
