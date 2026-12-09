<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Currencies/Edit.
 */
final class CurrencyEditProps extends Data
{
    public function __construct(
        public CurrencyData $currency,
        public CurrencyAbilities $can,
    ) {}
}
