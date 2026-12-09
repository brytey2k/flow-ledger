<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Currencies/Denominations/Edit.
 */
final class CurrencyDenominationEditProps extends Data
{
    /**
     * @param CurrencyData $currency
     * @param CurrencyDenominationData $denomination
     * @param list<OptionData> $types the denomination types to choose from
     */
    public function __construct(
        public CurrencyData $currency,
        public CurrencyDenominationData $denomination,
        public array $types,
    ) {}
}
