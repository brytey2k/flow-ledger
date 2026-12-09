<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/WorkflowStages/Edit.
 */
final class WorkflowStageEditProps extends Data
{
    /**
     * @param WorkflowTemplateData $template the template the stage belongs to
     * @param WorkflowStageFormData $stage
     * @param list<OptionData> $roles every role, by name
     * @param list<WorkflowStageGroupOptionData> $parallelGroups the template's parallel groups, by name
     */
    public function __construct(
        public WorkflowTemplateData $template,
        public WorkflowStageFormData $stage,
        public array $roles,
        public array $parallelGroups,
    ) {}
}
