<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * Eazi billing's side of a tenant, for its feature flags page.
 */
final class TenantBillingData extends Data
{
    /**
     * @param bool $handedToBilling
     * @param bool $enabled
     * @param bool $managed
     * @param string|null $accountUrl
     * @param TenantEntitlementData|null $entitlement
     * @param list<BillingFlagComparisonData> $comparison
     * @param list<string> $lockedFlags
     */
    public function __construct(
        /** The tenant's billingManaged flag. */
        public bool $handedToBilling,
        /** BILLING_ENABLED: while off, billing decides nothing even for a tenant handed to it. */
        public bool $enabled,
        /** Handed to billing and billing on: billing sets the flags it sells. */
        public bool $managed,
        /** The tenant's account in billing; null when BILLING_URL isn't set or the tenant has no IAM id. */
        public string|null $accountUrl,
        /** What billing last sent; null if nothing yet. */
        public TenantEntitlementData|null $entitlement,
        /** Every flag billing sets, billing's value against the tenant's; empty until billing has sent something. */
        public array $comparison,
        /** The flags the landlord can't change here because billing sets them. */
        public array $lockedFlags,
    ) {}
}
