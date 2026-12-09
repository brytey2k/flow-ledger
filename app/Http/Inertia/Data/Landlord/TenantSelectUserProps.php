<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use App\Http\Inertia\Data\PaginationData;
use Spatie\LaravelData\Data;

/**
 * The props of Landlord/Tenants/SelectUser.
 */
final class TenantSelectUserProps extends Data
{
    /**
     * @param LandlordTenantData $tenant
     * @param list<ImpersonationUserData> $users this page of the tenant's users, by first name
     * @param PaginationData $pagination
     * @param string $csrfToken the session's form token: "Impersonate" is a plain form that opens a new tab, as
     *                          Inertia's requests cannot
     */
    public function __construct(
        public LandlordTenantData $tenant,
        public array $users,
        public PaginationData $pagination,
        public string $csrfToken,
    ) {}
}
