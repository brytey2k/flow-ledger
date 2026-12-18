<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * One flag Eazi billing sets: what billing says and what the tenant has.
 */
final class BillingFlagComparisonData extends Data
{
    public function __construct(
        public string $value,
        public string $label,
        /** Billing's value; null when billing didn't send the feature. */
        public bool|null $billing,
        public bool $tenant,
    ) {}
}
