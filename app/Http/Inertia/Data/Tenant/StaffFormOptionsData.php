<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The choices of the staff form's selects.
 */
final class StaffFormOptionsData extends Data
{
    /**
     * @param list<OptionData> $departments
     * @param list<OptionData> $positions
     * @param list<OptionData> $branches only the branches the user may place staff in
     * @param list<OptionData> $roles only the roles the user may grant
     * @param list<OptionData> $unlinkedUsers user accounts no staff member is linked to, labelled "Name — email"
     * @param list<OptionData> $statuses the employment statuses
     */
    public function __construct(
        public array $departments,
        public array $positions,
        public array $branches,
        public array $roles,
        public array $unlinkedUsers,
        public array $statuses,
    ) {}
}
