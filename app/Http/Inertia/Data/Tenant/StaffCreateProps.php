<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Staff/Create.
 */
final class StaffCreateProps extends Data
{
    public function __construct(
        public StaffFormOptionsData $options,
    ) {}
}
