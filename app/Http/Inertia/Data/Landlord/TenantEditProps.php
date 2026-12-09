<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * The props of Landlord/Tenants/Edit.
 */
final class TenantEditProps extends Data
{
    /**
     * @param string $id the tenant's id (its subdomain), which cannot change
     * @param string $name the organisation's name as stored (empty when it has none)
     * @param string|null $idpTenantId the linked IdP tenant
     * @param list<IdpTenantOptionData> $idpTenants the IdP's tenants; empty when the IdP could not be asked
     */
    public function __construct(
        public string $id,
        public string $name,
        public string|null $idpTenantId,
        public array $idpTenants,
    ) {}
}
