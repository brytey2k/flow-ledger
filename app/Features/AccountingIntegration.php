<?php

declare(strict_types=1);

namespace App\Features;

use App\Enums\FeatureFlag;

/** Lets a tenant post its cash movements to the Business general ledger. Off until a landlord turns it on. */
class AccountingIntegration
{
    public string $name = FeatureFlag::AccountingIntegration->value;

    public function resolve(mixed $scope): mixed
    {
        return false;
    }
}
