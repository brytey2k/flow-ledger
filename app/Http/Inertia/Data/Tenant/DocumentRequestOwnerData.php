<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\WorkflowDocumentRequestStatus;
use App\Models\Tenant\Attachment;
use App\Models\Tenant\User;
use App\Models\Tenant\WorkflowDocumentRequest;
use Spatie\LaravelData\Data;

/**
 * An approver's request for more documents, as the requester sees it on their request's page: why they were asked and,
 * while uploads are open, what they have uploaded so far.
 */
final class DocumentRequestOwnerData extends Data
{
    /**
     * @param int $id
     * @param string $reason
     * @param bool $awaitingUploads whether the requester can still upload and submit; otherwise the approver is reviewing
     * @param list<DocumentRequestUploadData> $uploads
     */
    public function __construct(
        public int $id,
        public string $reason,
        public bool $awaitingUploads,
        public array $uploads,
    ) {}

    /**
     * The open document request as the viewer sees it, or null when there is none or the viewer is not the one asked.
     *
     * @param WorkflowDocumentRequest|null $documentRequest
     * @param User $viewer
     */
    public static function forViewer(WorkflowDocumentRequest|null $documentRequest, User $viewer): self|null
    {
        if ($documentRequest === null || $documentRequest->requester_user_id !== $viewer->id) {
            return null;
        }

        return new self(
            id: $documentRequest->id,
            reason: $documentRequest->reason,
            awaitingUploads: $documentRequest->status === WorkflowDocumentRequestStatus::AwaitingUploads,
            uploads: array_values($documentRequest->attachments->map(
                fn(Attachment $attachment): DocumentRequestUploadData => DocumentRequestUploadData::fromModel($attachment),
            )->all()),
        );
    }
}
