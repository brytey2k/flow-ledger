<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/WorkflowTemplates/Index.
 */
final class WorkflowTemplatesIndexProps extends Data
{
    /**
     * @param list<WorkflowTemplateData> $templates the current version of each template, by name
     * @param list<OptionData> $branches every branch, by name, for the branch filter
     * @param WorkflowTemplateFiltersData $filters
     * @param WorkflowTemplateAbilities $can
     */
    public function __construct(
        public array $templates,
        public array $branches,
        public WorkflowTemplateFiltersData $filters,
        public WorkflowTemplateAbilities $can,
    ) {}
}
