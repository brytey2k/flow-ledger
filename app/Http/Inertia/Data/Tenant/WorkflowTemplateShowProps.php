<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/WorkflowTemplates/Show.
 */
final class WorkflowTemplateShowProps extends Data
{
    /**
     * @param WorkflowTemplateData $template
     * @param list<WorkflowParallelGroupData> $parallelGroups
     * @param list<WorkflowStageData> $stages lowest display order first
     * @param WorkflowTemplateAbilities $can
     */
    public function __construct(
        public WorkflowTemplateData $template,
        public array $parallelGroups,
        public array $stages,
        public WorkflowTemplateAbilities $can,
    ) {}
}
