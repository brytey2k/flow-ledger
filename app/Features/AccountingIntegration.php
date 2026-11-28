<?php

declare(strict_types=1);

namespace App\Features;

use App\Enums\FeatureFlag;

/**
 * Offers a tenant the option to post its cash movements to the Business general ledger. Offered to every tenant;
 * each tenant decides whether to switch the integration on (it starts off), and a landlord can withdraw the offer
 * from a tenant by turning this flag off.
 */
class AccountingIntegration
{
    public string $name = FeatureFlag::AccountingIntegration->value;

    public function resolve(mixed $scope): mixed
    {
        return true;
    }
}
