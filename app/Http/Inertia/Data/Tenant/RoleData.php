<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Role;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A role as the Roles pages show it.
 */
final class RoleData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        /** How many users hold the role; null where the page does not show it. */
        public int|null $usersCount,
        /** How many permissions the role carries; null where the page does not show it. */
        public int|null $permissionsCount,
        public CarbonImmutable|null $createdAt,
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
            createdAt: $role->created_at?->toImmutable(),
        );
    }
}
