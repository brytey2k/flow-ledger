<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Currencies/Denominations/Create.
 */
final class CurrencyDenominationCreateProps extends Data
{
    /**
     * @param CurrencyData $currency
     * @param list<OptionData> $types the denomination types to choose from
     */
    public function __construct(
        public CurrencyData $currency,
        public array $types,
    ) {}
}
