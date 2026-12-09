<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Users/Edit.
 */
final class UserEditProps extends Data
{
    /**
     * @param UserData $user
     * @param list<int> $roleIds the roles the user holds
     * @param UserFormOptions $options
     * @param UserAbilities $can
     */
    public function __construct(
        public UserData $user,
        public array $roleIds,
        public UserFormOptions $options,
        public UserAbilities $can,
    ) {}
}
