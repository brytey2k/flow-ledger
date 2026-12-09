<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Branches/Create.
 */
final class BranchCreateProps extends Data
{
    public function __construct(
        public BranchFormOptions $options,
    ) {}
}
