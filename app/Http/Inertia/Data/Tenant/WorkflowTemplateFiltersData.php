<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The filters the workflow template list is narrowed by.
 */
final class WorkflowTemplateFiltersData extends Data
{
    public function __construct(
        public string|null $query,
        /** advance, expense or retirement; null for every type. */
        public string|null $type,
        public int|null $branchId,
    ) {}
}
