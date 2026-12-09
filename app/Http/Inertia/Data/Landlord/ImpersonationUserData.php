<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use App\Models\Tenant\User;
use Spatie\LaravelData\Data;

/**
 * A user of a tenant that a system admin can sign in as.
 */
final class ImpersonationUserData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string|null $email,
        /** The name of the user's branch; null when they have none. */
        public string|null $branch,
    ) {}

    public static function fromModel(User $user): self
    {
        return new self(
            id: $user->id,
            name: trim($user->first_name . ' ' . $user->last_name),
            email: $user->email,
            branch: $user->branch?->name,
        );
    }
}
