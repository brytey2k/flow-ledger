<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Landlord;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Landlord\OverviewTenantData;
use App\Http\Inertia\Data\Landlord\OverviewTotalsData;
use App\Http\Inertia\Data\Landlord\PlatformOverviewProps;
use App\Http\Inertia\Data\Landlord\StalledProcessData;
use App\Services\PlatformOverviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class PlatformOverviewController extends Controller
{
    public function index(PlatformOverviewService $overview): Response
    {
        $data = $overview->overview();

        $stalled = [];
        foreach (['scheduler', 'queue'] as $process) {
            $status = $data['heartbeat'][$process];
            if (! $status['ok']) {
                $stalled[] = new StalledProcessData(
                    process: $process,
                    lastSeenAgo: $status['last_seen_at'] !== null ? Carbon::createFromTimestamp($status['last_seen_at'])->diffForHumans() : null,
                );
            }
        }

        $tenants = [];
        foreach ($data['tenants'] as $row) {
            $tenants[] = OverviewTenantData::fromReading($row['tenant'], $row['reading']);
        }

        return Inertia::render('Landlord/Overview', new PlatformOverviewProps(
            oldestReadingAgo: $data['oldest_reading_at']?->diffForHumans(),
            stalledProcesses: $stalled,
            backupProblems: $data['backup_problems'],
            totals: new OverviewTotalsData(
                tenants: $data['totals']['tenants'],
                needingAttention: $data['totals']['needing_attention'],
                failedJobs: $data['totals']['failed_jobs'],
                blockedStages: $data['totals']['blocked_stages'],
            ),
            tenants: $tenants,
        ));
    }

    public function refresh(PlatformOverviewService $overview): RedirectResponse
    {
        $queued = $overview->queueRefreshAll();

        return redirect()->route('landlord.overview.index')->with('success', trans_choice('flash.landlord.overview_refreshing', $queued, ['count' => $queued]));
    }
}
