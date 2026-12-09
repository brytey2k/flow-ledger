<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Currencies/Denominations/Index.
 */
final class CurrencyDenominationsIndexProps extends Data
{
    /**
     * @param CurrencyData $currency
     * @param list<CurrencyDenominationData> $denominations ordered by sort order, then value
     * @param string|null $query the search the list is filtered by
     * @param string|null $type the denomination type the list is filtered by
     * @param list<OptionData> $types the denomination types to filter by
     */
    public function __construct(
        public CurrencyData $currency,
        public array $denominations,
        public string|null $query,
        public string|null $type,
        public array $types,
    ) {}
}
