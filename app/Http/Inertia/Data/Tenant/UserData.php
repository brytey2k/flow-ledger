<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\UserStatus;
use App\Models\Tenant\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

/**
 * A user as the Users list and a user's page show them. Load the user's roles first.
 */
final class UserData extends Data
{
    /**
     * @param int $id
     * @param string $firstName
     * @param string $lastName
     * @param string $email
     * @param UserStatus $status
     * @param list<string> $roles the names of the user's roles, in headline case ("Finance Manager")
     * @param bool $hasTwoStep
     * @param CarbonImmutable|null $createdAt
     */
    public function __construct(
        public int $id,
        public string $firstName,
        public string $lastName,
        public string $email,
        public UserStatus $status,
        public array $roles,
        /** Whether the user has two-step verification on. */
        public bool $hasTwoStep,
        public CarbonImmutable|null $createdAt,
    ) {}

    public static function fromModel(User $user): self
    {
        /** @var list<string> $roleNames */
        $roleNames = array_values($user->roles->pluck('name')->all());

        return new self(
            id: $user->id,
            firstName: $user->first_name,
            lastName: $user->last_name,
            email: $user->email,
            status: $user->status,
            roles: array_map(Str::headline(...), $roleNames),
            hasTwoStep: $user->hasMfaEnabled(),
            createdAt: $user->created_at?->toImmutable(),
        );
    }
}
