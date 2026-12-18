<?php

declare(strict_types=1);

namespace App\Features;

use App\Enums\FeatureFlag;

/**
 * Lets a tenant's staff dial the tenant's own USSD codes, on top of the Ussd flag: a paid add-on in Eazi billing. Off
 * until a landlord (or billing) turns it on; tenants that had their own codes before it existed had it turned on.
 */
class UssdOwnCodes
{
    public string $name = FeatureFlag::UssdOwnCodes->value;

    public function resolve(mixed $scope): mixed
    {
        return false;
    }
}
