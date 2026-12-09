<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Currencies/Index.
 */
final class CurrenciesIndexProps extends Data
{
    /**
     * @param list<CurrencyData> $currencies ordered by code
     * @param string|null $query the search the list is filtered by
     * @param CurrencyAbilities $can
     */
    public function __construct(
        public array $currencies,
        public string|null $query,
        public CurrencyAbilities $can,
    ) {}
}
