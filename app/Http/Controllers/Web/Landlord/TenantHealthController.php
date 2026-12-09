<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Landlord;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Landlord\CountData;
use App\Http\Inertia\Data\Landlord\LandlordTenantData;
use App\Http\Inertia\Data\Landlord\OverviewTenantData;
use App\Http\Inertia\Data\Landlord\StorageUsageData;
use App\Http\Inertia\Data\Landlord\TenantHealthProps;
use App\Models\Tenant;
use App\Services\TenantHealthService;
use Inertia\Inertia;
use Inertia\Response;

class TenantHealthController extends Controller
{
    public function index(Tenant $tenant, TenantHealthService $health): Response
    {
        $snapshot = $health->snapshot($tenant);

        return Inertia::render('Landlord/Tenants/Health', new TenantHealthProps(
            tenant: LandlordTenantData::fromModel($tenant),
            blockedStages: $snapshot['blocked_stages'],
            staleStages: $snapshot['stale_stages'],
            staleDays: TenantHealthService::STALE_STAGE_DAYS,
            overdueRetirements: $snapshot['overdue_retirements'],
            failedJobs: $snapshot['failed_jobs'],
            attachments: $snapshot['attachments'],
            storageSize: StorageUsageData::formatBytes($snapshot['storage_bytes']),
            lastBackupAgo: OverviewTenantData::ago($snapshot['last_backup_at']),
            lastRestoreTestAgo: OverviewTenantData::ago($snapshot['last_backup_verified_at']),
            lastActivityAgo: OverviewTenantData::ago($snapshot['last_activity_at']),
            paymentRequests: CountData::listOf($snapshot['payment_requests']),
            retirements: CountData::listOf($snapshot['retirements']),
            users: CountData::listOf($snapshot['users']),
        ));
    }
}
