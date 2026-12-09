<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

/**
 * A tenant's user as the landlord's user admin page lists them.
 */
final class AdminUserData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        /** `active`, `invited`, `suspended`… */
        public string $status,
        /** The status as words, such as "Active". */
        public string $statusLabel,
        /** Whether the user signs in through the IdP. */
        public bool $isOidcUser,
        /** Whether their IdP account is linked yet. */
        public bool $ssoLinked,
        public bool $twoStep,
    ) {}

    /**
     * @param array{id: int, name: string, email: string, status: string, sso_linked: bool, is_oidc_user: bool, two_step: bool} $user
     */
    public static function fromArray(array $user): self
    {
        return new self(
            id: $user['id'],
            name: $user['name'],
            email: $user['email'],
            status: $user['status'],
            statusLabel: Str::headline($user['status']),
            isOidcUser: $user['is_oidc_user'],
            ssoLinked: $user['sso_linked'],
            twoStep: $user['two_step'],
        );
    }
}
