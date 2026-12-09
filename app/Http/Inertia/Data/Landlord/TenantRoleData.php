<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use App\Models\Role;
use Spatie\LaravelData\Data;

/**
 * A role of a tenant, as the landlord's roles pages show it.
 */
final class TenantRoleData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        /** How many users have the role; null where the page does not show it. */
        public int|null $usersCount,
        /** How many permissions the role grants; null where the page does not show it. */
        public int|null $permissionsCount,
    ) {}

    public static function fromModel(Role $role): self
    {
        $usersCount = $role->getAttribute('users_count');
        $permissionsCount = $role->getAttribute('permissions_count');

        return new self(
            id: $role->id,
            name: $role->name,
            usersCount: is_numeric($usersCount) ? (int) $usersCount : null,
            permissionsCount: is_numeric($permissionsCount) ? (int) $permissionsCount : null,
        );
    }
}
