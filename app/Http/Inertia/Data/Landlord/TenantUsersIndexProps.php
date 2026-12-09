<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\PaginationData;
use Spatie\LaravelData\Data;

/**
 * The props of Landlord/Tenants/Users/Index.
 */
final class TenantUsersIndexProps extends Data
{
    /**
     * @param LandlordTenantData $tenant
     * @param list<TenantUserData> $users this page of the tenant's users, by first name
     * @param PaginationData $pagination
     * @param list<OptionData> $roles the role filter's choices
     * @param string|null $query the search the list is filtered by
     * @param int|null $roleId the role the list is filtered by
     */
    public function __construct(
        public LandlordTenantData $tenant,
        public array $users,
        public PaginationData $pagination,
        public array $roles,
        public string|null $query,
        public int|null $roleId,
    ) {}
}
