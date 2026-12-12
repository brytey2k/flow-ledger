<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Tenant;
use Illuminate\Support\Collection;

class TenantRepository
{
    public function findByIdpTenantId(string $idpTenantId): Tenant|null
    {
        return Tenant::query()->where('idp_tenant_id', $idpTenantId)->first();
    }

    /**
     * The tenants an IdP provisioning request collides with: the one already
     * linked to the IdP tenant and the one holding the requested subdomain.
     * Read through cursor() because get() returns Stancl's untyped TenantCollection.
     *
     * @param string $idpTenantId
     * @param string $subdomain
     *
     * @return Collection<int, Tenant>
     */
    public function findProvisioningConflicts(string $idpTenantId, string $subdomain): Collection
    {
        /** @var Collection<int, Tenant> $tenants */
        $tenants = Tenant::query()
            ->where('idp_tenant_id', $idpTenantId)
            ->orWhere('id', $subdomain)
            ->cursor()
            ->collect();

        return $tenants;
    }
}
