<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Staff/Index.
 */
final class StaffIndexProps extends Data
{
    /**
     * @param list<StaffListItemData> $staff the staff in the user's branches, by last name then first name
     * @param StaffFiltersData $filters
     * @param list<OptionData> $departments
     * @param list<OptionData> $positions
     * @param list<OptionData> $branches only the branches the user may see
     * @param StaffAbilities $can
     * @param bool $hiresInEaziHr
     */
    public function __construct(
        public array $staff,
        public StaffFiltersData $filters,
        public array $departments,
        public array $positions,
        public array $branches,
        public StaffAbilities $can,
        /** Whether staff are hired in Eazi HR, so they cannot be added or imported here. */
        public bool $hiresInEaziHr,
    ) {}
}
