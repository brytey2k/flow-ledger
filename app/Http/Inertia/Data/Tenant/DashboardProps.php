<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Services\DashboardAnalyticsService;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Dashboard/Index.
 *
 * @phpstan-import-type DashboardPayload from DashboardAnalyticsService
 */
final class DashboardProps extends Data
{
    /**
     * @param CarbonImmutable $today the date the header shows
     * @param list<DashboardLowCashBranchData> $lowCashBranches the branches below their cash alert threshold; empty
     *                                                          for users who may not access settings
     * @param DashboardSummaryData $summary
     * @param DashboardWorkloadData $workload
     * @param list<DashboardCountRowData> $approvalAging active approval stages by how long they have waited
     * @param list<DashboardSpendRowData> $monthlySpend disbursements per month, oldest first
     * @param list<DashboardSpendRowData> $topSpendingBranches the branches that disbursed most in the last 30 days
     */
    public function __construct(
        public CarbonImmutable $today,
        public array $lowCashBranches,
        public DashboardSummaryData $summary,
        public DashboardWorkloadData $workload,
        public array $approvalAging,
        public array $monthlySpend,
        public array $topSpendingBranches,
    ) {}

    /**
     * @param DashboardPayload $payload
     * @param CarbonImmutable $today
     */
    public static function fromPayload(array $payload, CarbonImmutable $today): self
    {
        return new self(
            today: $today,
            lowCashBranches: array_values(array_map(DashboardLowCashBranchData::fromPayload(...), $payload['insights']['low_cash_branches'])),
            summary: DashboardSummaryData::fromPayload($payload['summary']),
            workload: DashboardWorkloadData::fromPayload($payload['personal']),
            approvalAging: array_values(array_map(DashboardCountRowData::fromAgingBucket(...), $payload['pipeline']['approval_aging_buckets'])),
            monthlySpend: array_values(array_map(DashboardSpendRowData::fromMonth(...), $payload['trends']['monthly_spend'])),
            topSpendingBranches: array_values(array_map(DashboardSpendRowData::fromBranch(...), $payload['insights']['top_spending_branches_30d'])),
        );
    }
}
