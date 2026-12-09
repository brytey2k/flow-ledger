<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use App\Models\Tenant\User;
use Spatie\LaravelData\Data;

/**
 * A user of a tenant, as the landlord's users pages show them.
 */
final class TenantUserData extends Data
{
    /**
     * @param int $id
     * @param string $name
     * @param string|null $email
     * @param list<string> $roles the names of their roles
     * @param int $permissionsCount how many permissions they are given directly (not through a role)
     */
    public function __construct(
        public int $id,
        public string $name,
        public string|null $email,
        public array $roles,
        public int $permissionsCount,
    ) {}

    public static function fromModel(User $user): self
    {
        return new self(
            id: $user->id,
            name: trim($user->first_name . ' ' . $user->last_name),
            email: $user->email,
            roles: array_values($user->roles->pluck('name')->map(static fn(mixed $name): string => is_string($name) ? $name : '')->all()),
            permissionsCount: $user->permissions->count(),
        );
    }
}
