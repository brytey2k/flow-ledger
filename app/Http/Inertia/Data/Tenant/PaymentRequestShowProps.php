<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/PaymentRequests/Show.
 */
final class PaymentRequestShowProps extends Data
{
    /**
     * @param PaymentRequestDetailData $request
     * @param list<PaymentRequestItemData> $items
     * @param list<PaymentRequestRetirementData> $retirements the advance's retirements, newest first
     * @param list<RequestAttachmentData> $attachments the expense's source documents
     * @param DocumentRequestOwnerData|null $documentRequest the open request for more documents, when the viewer is the one asked
     * @param list<RequestTimelineEntryData> $timeline activities and comments, newest first
     * @param list<WorkflowStageSummaryData> $stages the stages of the workflow the request is going through, in order; empty when it is in none
     * @param int|null $activeRetirementId the advance's retirement under way, if any
     * @param PayrollDeductionData|null $payrollDeduction the advance's latest request to be recovered through payroll
     * @param PayrollDeductionOfferData|null $payrollDeductionOffer set when the viewer may send the advance to payroll now
     * @param PaymentRequestShowAbilities $can
     */
    public function __construct(
        public PaymentRequestDetailData $request,
        public array $items,
        public array $retirements,
        public array $attachments,
        public DocumentRequestOwnerData|null $documentRequest,
        public array $timeline,
        public array $stages,
        public int|null $activeRetirementId,
        public PayrollDeductionData|null $payrollDeduction,
        public PayrollDeductionOfferData|null $payrollDeductionOffer,
        public PaymentRequestShowAbilities $can,
    ) {}
}
