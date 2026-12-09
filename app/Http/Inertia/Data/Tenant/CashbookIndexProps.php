<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\PaginationData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Cashbook/Index.
 */
final class CashbookIndexProps extends Data
{
    /**
     * @param CashbookBranchData $branch
     * @param CashbookCurrencyData $currency
     * @param string $balance the cashbook's balance without its symbol: "15,450.00"
     * @param list<CashbookEntryData> $entries this page's entries, latest first
     * @param PaginationData $pagination
     * @param CashbookFiltersData $filters
     * @param string $exportUrl the CSV download of the entries, carrying the filters
     * @param string $today Y-m-d, the latest date the date filters allow
     * @param CashbookAbilities $can
     */
    public function __construct(
        public CashbookBranchData $branch,
        public CashbookCurrencyData $currency,
        public string $balance,
        public array $entries,
        public PaginationData $pagination,
        public CashbookFiltersData $filters,
        public string $exportUrl,
        public string $today,
        public CashbookAbilities $can,
    ) {}
}
