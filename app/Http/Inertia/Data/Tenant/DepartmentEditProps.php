<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Departments/Edit.
 */
final class DepartmentEditProps extends Data
{
    public function __construct(
        public DepartmentData $department,
        public DepartmentAbilities $can,
    ) {}
}
