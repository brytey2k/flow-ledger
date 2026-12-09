<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Staff/Show.
 */
final class StaffShowProps extends Data
{
    public function __construct(
        public StaffData $staff,
        public StaffAbilities $can,
    ) {}
}
