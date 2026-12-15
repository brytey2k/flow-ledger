<?php

declare(strict_types=1);

namespace App\Features;

use App\Enums\FeatureFlag;

/**
 * Lets a tenant's staff dial a USSD code to request advances and check their requests. Off until a landlord turns it
 * on for the tenant; turning it off stops dialling on every code, the tenant's own and the shared ones.
 */
class Ussd
{
    public string $name = FeatureFlag::Ussd->value;

    public function resolve(mixed $scope): mixed
    {
        return false;
    }
}
