<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * The props of Landlord/Tenants/UserAdmin.
 */
final class TenantUserAdminProps extends Data
{
    /**
     * @param LandlordTenantData $tenant
     * @param list<AdminUserData> $users
     * @param string $search the name or email the list is filtered by
     */
    public function __construct(
        public LandlordTenantData $tenant,
        public array $users,
        public string $search,
    ) {}
}
