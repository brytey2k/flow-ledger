<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\User;
use Spatie\LaravelData\Data;

/**
 * What the user may do with workflow templates, decided here so the pages only show what the routes will allow. The
 * routes still check every request: adding a template needs `create workflow template`; changing one, its stages and
 * parallel groups, publishing or discarding a draft needs `edit workflow template`; deleting one needs `delete workflow
 * template`.
 */
final class WorkflowTemplateAbilities extends Data
{
    public function __construct(
        public bool $create,
        public bool $edit,
        public bool $delete,
    ) {}

    public static function for(User $user): self
    {
        return new self(
            create: $user->can(PermissionKey::CreateWorkflowTemplate->value),
            edit: $user->can(PermissionKey::EditWorkflowTemplate->value),
            delete: $user->can(PermissionKey::DeleteWorkflowTemplate->value),
        );
    }
}
