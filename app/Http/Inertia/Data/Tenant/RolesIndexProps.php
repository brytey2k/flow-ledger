<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Roles/Index.
 */
final class RolesIndexProps extends Data
{
    /**
     * @param list<RoleData> $roles ordered by name, with their user and permission counts
     * @param string|null $query the search the list is filtered by
     * @param list<int> $clonableRoleIds the roles whose permissions the user could grant, so may clone
     * @param RoleAbilities $can
     */
    public function __construct(
        public array $roles,
        public string|null $query,
        public array $clonableRoleIds,
        public RoleAbilities $can,
    ) {}
}
