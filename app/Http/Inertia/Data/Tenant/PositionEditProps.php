<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Positions/Edit.
 */
final class PositionEditProps extends Data
{
    public function __construct(
        public PositionData $position,
        public PositionAbilities $can,
    ) {}
}
