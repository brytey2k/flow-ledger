<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/CashBalanceThresholds/Index.
 */
final class CashBalanceThresholdsIndexProps extends Data
{
    /**
     * @param CashBalanceSummaryData $summary
     * @param list<CashBalanceBranchData> $branches every branch, by position
     * @param list<OptionData> $users everyone who can be alerted, by name
     */
    public function __construct(
        public CashBalanceSummaryData $summary,
        public array $branches,
        public array $users,
    ) {}
}
