<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * The props of Landlord/Tenants/DataTools.
 */
final class TenantDataToolsProps extends Data
{
    /**
     * @param LandlordTenantData $tenant
     * @param string $confirmName the name to type to run a destructive tool: the tenant's name, or its id
     * @param bool $hasActiveRun whether a tool is queued or running, which blocks new runs
     * @param list<DataToolData> $tools
     * @param DataToolPreviewData|null $preview the preview just asked for
     * @param list<DataToolRunData> $recentRuns the latest runs, newest first
     */
    public function __construct(
        public LandlordTenantData $tenant,
        public string $confirmName,
        public bool $hasActiveRun,
        public array $tools,
        public DataToolPreviewData|null $preview,
        public array $recentRuns,
    ) {}
}
