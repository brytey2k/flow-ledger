<?php

declare(strict_types=1);

namespace App\Features;

use App\Enums\FeatureFlag;

/**
 * Offers a tenant the eazi-hr integration: eazi-hr keeps its staff records up to date, and unretired advances can be
 * recovered through eazi-hr's payroll. A landlord turns it on per tenant (it starts off); the tenant then switches the
 * integration on and names eazi-hr's IAM client in its own settings.
 */
class EaziHrIntegration
{
    public string $name = FeatureFlag::EaziHrIntegration->value;

    public function resolve(mixed $scope): mixed
    {
        return false;
    }
}
