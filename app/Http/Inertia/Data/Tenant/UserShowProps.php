<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Users/Show.
 */
final class UserShowProps extends Data
{
    public function __construct(
        public UserData $user,
        /** The name of the user's home branch; null when they have none. */
        public string|null $branchName,
        /** The staff profile linked to the user, if any. */
        public int|null $staffProfileId,
        public string|null $staffProfileName,
        public UserAbilities $can,
    ) {}
}
