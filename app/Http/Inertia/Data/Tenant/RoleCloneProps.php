<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Roles/Clone.
 */
final class RoleCloneProps extends Data
{
    public function __construct(
        /** The role being copied, with its permission count. */
        public RoleData $role,
    ) {}
}
