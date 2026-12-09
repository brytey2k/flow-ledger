<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The dashboard's four stat tiles.
 */
final class DashboardSummaryData extends Data
{
    public function __construct(
        /** The workflow stages waiting on the user's approval. */
        public int $pendingApprovals,
        /** The approved payment requests the user may disburse. */
        public int $pendingDisbursements,
        /** What was disbursed in the last 30 days, as number_format() writes it, "1,234.50". */
        public string $disbursedTotal30d,
        public int $requestsCreated30d,
        /** Advances disbursed over 30 days ago and still not retired. */
        public int $overdueAdvances,
        /** The share of workflows sent back in the last 30 days, to one decimal place, "12.5" (without the %). */
        public string $sendBackRate30d,
    ) {}

    /**
     * @param array{pending_approvals: int, pending_disbursements: int, overdue_advances: int, low_cash_branches: int, requests_created_30d: int, disbursed_total_30d: float, send_back_rate_30d: float} $summary
     */
    public static function fromPayload(array $summary): self
    {
        return new self(
            pendingApprovals: $summary['pending_approvals'],
            pendingDisbursements: $summary['pending_disbursements'],
            disbursedTotal30d: number_format((float) $summary['disbursed_total_30d'], 2),
            requestsCreated30d: $summary['requests_created_30d'],
            overdueAdvances: $summary['overdue_advances'],
            sendBackRate30d: number_format((float) $summary['send_back_rate_30d'], 1),
        );
    }
}
