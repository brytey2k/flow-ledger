<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * The props of Landlord/Tenants/Create.
 */
final class TenantCreateProps extends Data
{
    /**
     * @param list<IdpTenantOptionData> $idpTenants the IdP's tenants; empty when the IdP could not be asked, and the
     *                                              form then takes the id typed in
     */
    public function __construct(
        public array $idpTenants,
    ) {}
}
