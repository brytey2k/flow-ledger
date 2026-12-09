<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Branch;
use App\Models\Tenant\Cashbook;
use App\Models\Tenant\Currency;
use Spatie\LaravelData\Data;

/**
 * How much cash a branch's cashbook can still release, as the tiles above the disbursements list show it. The sums are
 * formatted without their symbol: "46,670.00".
 */
final class DisbursementCashPositionData extends Data
{
    public function __construct(
        /** Null when the cashbook's branch is gone. */
        public string|null $branchName,
        public string $currencySymbol,
        /** The balance less what is approved and not yet paid out. */
        public string $availableCash,
        /** Whether the approved requests exceed the balance, which the tile shows in red. */
        public bool $isOvercommitted,
        public string $currentBalance,
        public string $approvedAwaitingRelease,
    ) {}

    /**
     * @param array{cashbook: Cashbook, current_balance: float, approved_awaiting_release: float, available_uncommitted_cash: float} $position
     *                                                                                                                                         one cashbook of ReportService::cashPosition()
     */
    public static function fromPosition(array $position): self
    {
        $cashbook = $position['cashbook'];
        /** @var Branch|null $branch null once the cashbook's branch is gone */
        $branch = $cashbook->branch;
        /** @var Currency|null $currency */
        $currency = $cashbook->currency;

        return new self(
            branchName: $branch?->name,
            currencySymbol: $currency->symbol ?? '',
            availableCash: number_format($position['available_uncommitted_cash'], 2),
            isOvercommitted: $position['available_uncommitted_cash'] < 0,
            currentBalance: number_format($position['current_balance'], 2),
            approvedAwaitingRelease: number_format($position['approved_awaiting_release'], 2),
        );
    }
}
