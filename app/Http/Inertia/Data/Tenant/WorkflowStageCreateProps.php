<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/WorkflowStages/Create.
 */
final class WorkflowStageCreateProps extends Data
{
    /**
     * @param WorkflowTemplateData $template the template the stage is added to
     * @param list<OptionData> $roles every role, by name
     * @param list<WorkflowStageGroupOptionData> $parallelGroups the template's parallel groups, by name
     */
    public function __construct(
        public WorkflowTemplateData $template,
        public array $roles,
        public array $parallelGroups,
    ) {}
}
