<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * The props of Landlord/Overview.
 */
final class PlatformOverviewProps extends Data
{
    /**
     * @param string|null $oldestReadingAgo when the oldest stored reading was taken, as "3 minutes ago"
     * @param list<StalledProcessData> $stalledProcesses the background processes that have not checked in lately
     * @param list<string> $backupProblems
     * @param OverviewTotalsData $totals
     * @param list<OverviewTenantData> $tenants ordered by id
     */
    public function __construct(
        public string|null $oldestReadingAgo,
        public array $stalledProcesses,
        public array $backupProblems,
        public OverviewTotalsData $totals,
        public array $tenants,
    ) {}
}
