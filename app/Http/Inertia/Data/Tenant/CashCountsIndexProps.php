<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\PaginationData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/CashCount/Index.
 */
final class CashCountsIndexProps extends Data
{
    /**
     * @param CashbookBranchData $branch
     * @param CashbookCurrencyData $currency the currency of the branch's cashbook, which every sum is in
     * @param list<CashCountData> $cashCounts this page's counts, latest first
     * @param PaginationData $pagination
     * @param CashCountFiltersData $filters
     * @param CashCountAbilities $can
     */
    public function __construct(
        public CashbookBranchData $branch,
        public CashbookCurrencyData $currency,
        public array $cashCounts,
        public PaginationData $pagination,
        public CashCountFiltersData $filters,
        public CashCountAbilities $can,
    ) {}
}
