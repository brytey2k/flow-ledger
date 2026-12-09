<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Roles/Edit.
 */
final class RoleEditProps extends Data
{
    public function __construct(
        public RoleData $role,
        public RoleAbilities $can,
    ) {}
}
