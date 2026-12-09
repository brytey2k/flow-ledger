<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Staff/Edit.
 */
final class StaffEditProps extends Data
{
    public function __construct(
        public StaffData $staff,
        /** The form's choices; `unlinkedUsers` is empty when the staff member already has an account. */
        public StaffFormOptionsData $options,
        public StaffAbilities $can,
    ) {}
}
