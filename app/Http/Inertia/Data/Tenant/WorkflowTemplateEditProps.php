<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/WorkflowTemplates/Edit.
 */
final class WorkflowTemplateEditProps extends Data
{
    public function __construct(
        public WorkflowTemplateData $template,
        public WorkflowTemplateAbilities $can,
    ) {}
}
