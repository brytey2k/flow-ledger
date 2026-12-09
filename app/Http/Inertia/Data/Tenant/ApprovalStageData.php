<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\WorkflowInstanceStage;
use App\Models\Tenant\WorkflowStage;
use App\Models\Tenant\WorkflowTemplate;
use Spatie\LaravelData\Data;

/**
 * The stage of a request's workflow an approver is deciding on.
 */
final class ApprovalStageData extends Data
{
    public function __construct(
        /** The stage of the request's workflow: the key the approval routes take. */
        public int $id,
        public string $name,
        /** Whether the stage still waits on a decision. */
        public bool $isActive,
        public bool $allowSendBack,
        public bool $allowDocumentRequests,
        /** The version of the workflow the request runs through. */
        public int|null $templateVersion,
    ) {}

    public static function fromModel(WorkflowInstanceStage $instanceStage): self
    {
        /** @var WorkflowStage $stage */
        $stage = $instanceStage->stage;
        /** @var WorkflowTemplate|null $template */
        $template = $instanceStage->instance?->template;

        return new self(
            id: $instanceStage->id,
            name: $stage->name,
            isActive: $instanceStage->isActive(),
            allowSendBack: (bool) $stage->allow_send_back,
            allowDocumentRequests: (bool) $stage->allow_document_requests,
            templateVersion: $template === null ? null : (int) $template->version,
        );
    }
}
