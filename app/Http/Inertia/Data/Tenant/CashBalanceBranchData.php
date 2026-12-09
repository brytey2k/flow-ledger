<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Branch;
use App\Models\Tenant\CashBalanceThreshold;
use App\Models\Tenant\Currency;
use Spatie\LaravelData\Data;

/**
 * A branch on the cash balance thresholds page: its cashbook balance and its alert rule, if it has one.
 */
final class CashBalanceBranchData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        /** The branch currency's symbol; empty when the branch has none. */
        public string $currencySymbol,
        /** The cashbook's balance as number_format() writes it, "1,234.50"; null when the branch has no cashbook. */
        public string|null $balance,
        public CashBalanceThresholdData|null $threshold,
    ) {}

    public static function fromModel(Branch $branch, CashBalanceThreshold|null $threshold): self
    {
        /** @var Currency|null $currency the branch's currency may have been removed */
        $currency = $branch->currency;

        return new self(
            id: $branch->id,
            name: $branch->name,
            currencySymbol: $currency === null ? '' : $currency->symbol,
            balance: $branch->cashbook ? number_format((float) $branch->cashbook->balance, 2) : null,
            threshold: $threshold ? CashBalanceThresholdData::fromModel($threshold) : null,
        );
    }
}
