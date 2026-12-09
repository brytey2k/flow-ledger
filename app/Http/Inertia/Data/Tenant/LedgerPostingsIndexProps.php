<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\PaginationData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Accounting/Postings.
 */
final class LedgerPostingsIndexProps extends Data
{
    /**
     * @param list<LedgerPostingData> $postings the page's journals, newest first
     * @param PaginationData $pagination
     * @param list<LedgerPostingSummaryTileData> $summary
     * @param list<OptionData> $statuses every status the list can be narrowed to
     * @param string|null $query
     * @param string|null $status
     * @param bool $isActive
     * @param LedgerReconciliationAlertData|null $reconciliationAlert
     * @param bool $canManage
     */
    public function __construct(
        public array $postings,
        public PaginationData $pagination,
        public array $summary,
        public array $statuses,
        public string|null $query,
        public string|null $status,
        /** Whether the integration is switched on; the page warns while it is off. */
        public bool $isActive,
        public LedgerReconciliationAlertData|null $reconciliationAlert,
        /** Whether the user may change the integration's settings. */
        public bool $canManage,
    ) {}
}
