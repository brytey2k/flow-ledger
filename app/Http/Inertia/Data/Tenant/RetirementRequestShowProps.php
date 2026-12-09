<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/RetirementRequests/Show.
 */
final class RetirementRequestShowProps extends Data
{
    /**
     * @param RetirementDetailData $retirement
     * @param list<RetirementLineItemData> $items the expenditure lines
     * @param list<RequestAttachmentData> $attachments
     * @param DocumentRequestOwnerData|null $documentRequest an approver's open request for more documents, when the viewer is the one asked
     * @param list<RequestTimelineEntryData> $timeline activities and comments, newest first
     * @param list<WorkflowStageSummaryData>|null $stages the active workflow's stages in order; null when none is running
     * @param RetirementShowAbilities $can
     */
    public function __construct(
        public RetirementDetailData $retirement,
        public array $items,
        public array $attachments,
        public DocumentRequestOwnerData|null $documentRequest,
        public array $timeline,
        public array|null $stages,
        public RetirementShowAbilities $can,
    ) {}
}
