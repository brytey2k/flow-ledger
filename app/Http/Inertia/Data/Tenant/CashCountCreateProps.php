<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/CashCount/Create.
 */
final class CashCountCreateProps extends Data
{
    /**
     * @param CashbookBranchData $branch
     * @param CashbookCurrencyData $currency
     * @param float $balance the cashbook's balance, which the count is compared against as it is typed
     * @param string $formattedBalance the balance as the page shows it: "1,250.00"
     * @param list<CashCountDenominationData> $denominations the currency's notes and coins, in their sort order; each
     *                                                       one's place in the list is its index in the submitted items
     */
    public function __construct(
        public CashbookBranchData $branch,
        public CashbookCurrencyData $currency,
        public float $balance,
        public string $formattedBalance,
        public array $denominations,
    ) {}
}
