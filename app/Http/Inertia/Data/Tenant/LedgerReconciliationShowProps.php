<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Accounting/Reconciliation.
 */
final class LedgerReconciliationShowProps extends Data
{
    /**
     * @param list<OptionData> $months the months on offer, newest first, valued "2026-11"
     * @param string $month
     * @param ReconciliationNoticeData $notice
     * @param ReconciliationReportData|null $report
     * @param bool $canReconcile
     * @param bool $reconcileAvailable
     */
    public function __construct(
        public array $months,
        /** The month shown, "2026-11". */
        public string $month,
        public ReconciliationNoticeData $notice,
        /** Null when the month was never reconciled, or its last run failed. */
        public ReconciliationReportData|null $report,
        /** Whether the user may run the reconciliation now: the button shows for them. */
        public bool $canReconcile,
        /** Whether a run can start now: the integration is on and a queue worker can take it. */
        public bool $reconcileAvailable,
    ) {}
}
