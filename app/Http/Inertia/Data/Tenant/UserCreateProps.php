<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Users/Create and Tenant/Users/Invite (where the IdP holds the users' identities).
 */
final class UserCreateProps extends Data
{
    public function __construct(
        public UserFormOptions $options,
    ) {}
}
