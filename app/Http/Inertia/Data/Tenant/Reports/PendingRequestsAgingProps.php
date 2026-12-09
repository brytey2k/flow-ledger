<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Reports/PendingRequestsAging.
 */
final class PendingRequestsAgingProps extends Data
{
    /**
     * @param list<ReportAgingBucketData> $buckets the four aging buckets, youngest first
     * @param list<PendingStageRowData> $stages longest waiting first
     */
    public function __construct(
        public array $buckets,
        public array $stages,
    ) {}
}
