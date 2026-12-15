<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * The props of Landlord/Tenants/PhoneNumbers.
 */
final class TenantPhoneNumbersProps extends Data
{
    /**
     * @param LandlordTenantData $tenant
     * @param list<PhoneNumberProblemData> $problems
     */
    public function __construct(
        public LandlordTenantData $tenant,
        public array $problems,
    ) {}
}
