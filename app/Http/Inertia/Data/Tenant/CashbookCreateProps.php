<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Cashbook/Create.
 */
final class CashbookCreateProps extends Data
{
    public function __construct(
        public CashbookBranchData $branch,
        public CashbookCurrencyData $currency,
        /** Y-m-d: the date the receipt defaults to, and the latest it may have. */
        public string $today,
    ) {}
}
