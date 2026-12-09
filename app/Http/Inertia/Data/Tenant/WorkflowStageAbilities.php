<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\User;
use Spatie\LaravelData\Data;

/**
 * What the viewer may do about a workflow stage's approvers from a request's page: seeing who may approve, retrying a
 * blocked stage, adding a recovery fallback and updating the main workflow all need `edit workflow template`; opening a
 * prepared workflow draft needs `access workflow templates`.
 */
final class WorkflowStageAbilities extends Data
{
    public function __construct(
        public bool $editWorkflowTemplate,
        public bool $accessWorkflowTemplates,
    ) {}

    public static function for(User $user): self
    {
        return new self(
            editWorkflowTemplate: $user->can(PermissionKey::EditWorkflowTemplate->value),
            accessWorkflowTemplates: $user->can(PermissionKey::AccessWorkflowTemplates->value),
        );
    }
}
