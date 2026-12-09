<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Departments/Index.
 */
final class DepartmentsIndexProps extends Data
{
    /**
     * @param list<DepartmentData> $departments ordered by name
     * @param string|null $query the search the list is filtered by
     * @param DepartmentAbilities $can
     */
    public function __construct(
        public array $departments,
        public string|null $query,
        public DepartmentAbilities $can,
    ) {}
}
