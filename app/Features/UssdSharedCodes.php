<?php

declare(strict_types=1);

namespace App\Features;

use App\Enums\FeatureFlag;

/**
 * Lets a tenant use the shared USSD codes, which Flow Ledger pays for, on top of the Ussd flag. The tenant's own codes
 * work without it.
 */
class UssdSharedCodes
{
    public string $name = FeatureFlag::UssdSharedCodes->value;

    public function resolve(mixed $scope): mixed
    {
        return false;
    }
}
