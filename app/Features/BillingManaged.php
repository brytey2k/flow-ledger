<?php

declare(strict_types=1);

namespace App\Features;

/**
 * Whether Eazi billing decides the tenant's feature flags and its lifecycle (the past-due banner, read-only once
 * suspended or cancelled). Off by default: billing's entitlements are then only stored and compared with the tenant's
 * own flags on the landlord page. Set by a landlord, never by billing; not one of the FeatureFlag toggles.
 */
class BillingManaged
{
    public const string NAME = 'billingManaged';

    public string $name = self::NAME;

    public function resolve(mixed $scope): mixed
    {
        return false;
    }
}
