<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The filters the staff list is narrowed by, as they are in the URL; null where one is not set.
 */
final class StaffFiltersData extends Data
{
    public function __construct(
        public string|null $query,
        public int|null $departmentId,
        public int|null $positionId,
        public int|null $branchId,
    ) {}
}
