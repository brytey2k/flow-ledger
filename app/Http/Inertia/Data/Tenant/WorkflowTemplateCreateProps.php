<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/WorkflowTemplates/Create.
 */
final class WorkflowTemplateCreateProps extends Data
{
    /**
     * @param list<OptionData> $branches every branch, by name, for the template's branch
     */
    public function __construct(
        public array $branches,
    ) {}
}
