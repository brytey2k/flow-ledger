<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/WorkflowTemplates/Versions.
 */
final class WorkflowTemplateVersionsProps extends Data
{
    /**
     * @param WorkflowTemplateData $template the version the history was opened from
     * @param list<WorkflowTemplateVersionData> $versions every version of the template, newest first
     */
    public function __construct(
        public WorkflowTemplateData $template,
        public array $versions,
    ) {}
}
