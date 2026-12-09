<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * A branch whose cashbook balance has dropped below its alert threshold, as the dashboard's alert card lists it.
 */
final class DashboardLowCashBranchData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        /** The branch currency's symbol; empty when the branch has none. */
        public string $currencySymbol,
        /** The cashbook's balance as number_format() writes it, "1,234.50". */
        public string $balance,
        /** The alert threshold as number_format() writes it, "1,234.50". */
        public string $threshold,
    ) {}

    /**
     * @param array{id: int, name: string, balance: float, threshold: float, currency_symbol: string, currency_code: string} $row
     */
    public static function fromPayload(array $row): self
    {
        return new self(
            id: $row['id'],
            name: $row['name'],
            currencySymbol: $row['currency_symbol'],
            balance: number_format((float) $row['balance'], 2),
            threshold: number_format((float) $row['threshold'], 2),
        );
    }
}
