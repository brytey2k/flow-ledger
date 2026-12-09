<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Reports/OutstandingAdvances.
 */
final class OutstandingAdvancesProps extends Data
{
    /**
     * @param list<OptionData> $branches the branches the user may filter by
     * @param string|null $branchId the branch filtered by
     * @param list<ReportAgingBucketData> $buckets the three aging buckets, youngest first
     * @param list<OutstandingAdvanceRowData> $advances
     */
    public function __construct(
        public array $branches,
        public string|null $branchId,
        public array $buckets,
        public array $advances,
    ) {}
}
