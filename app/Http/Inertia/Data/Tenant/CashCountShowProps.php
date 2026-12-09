<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/CashCount/Show.
 */
final class CashCountShowProps extends Data
{
    /**
     * @param CashbookBranchData $branch
     * @param CashbookCurrencyData $currency
     * @param CashCountData $cashCount
     * @param list<CashCountItemData> $items the count's lines, smallest denomination first
     * @param CashCountAbilities $can
     */
    public function __construct(
        public CashbookBranchData $branch,
        public CashbookCurrencyData $currency,
        public CashCountData $cashCount,
        public array $items,
        public CashCountAbilities $can,
    ) {}
}
