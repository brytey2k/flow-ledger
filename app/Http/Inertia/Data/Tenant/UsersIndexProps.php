<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Users/Index.
 */
final class UsersIndexProps extends Data
{
    /**
     * @param list<UserData> $users newest first
     * @param list<OptionData> $statuses the user statuses to filter by
     * @param list<OptionData> $roles every role, to filter by
     * @param string|null $query the search the list is filtered by
     * @param string|null $status the status the list is filtered by
     * @param int|null $roleId the role the list is filtered by
     * @param bool $identityDelegated whether the IdP holds the users' identities, so invitations are resent through it
     * @param bool $requiresTwoStep whether the workspace requires everyone to use two-step verification
     * @param bool $passwordSignInAllowed whether people may sign in with a password here, not only through single sign-on
     * @param UserAbilities $can
     */
    public function __construct(
        public array $users,
        public array $statuses,
        public array $roles,
        public string|null $query,
        public string|null $status,
        public int|null $roleId,
        public bool $identityDelegated,
        public bool $requiresTwoStep,
        public bool $passwordSignInAllowed,
        public UserAbilities $can,
    ) {}
}
