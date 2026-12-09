<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Landlord;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Landlord\LandlordTenantData;
use App\Http\Inertia\Data\Landlord\StorageUsageData;
use App\Http\Inertia\Data\Landlord\TenantStorageProps;
use App\Models\Tenant;
use App\Services\AuditLogRecorder;
use App\Services\TenantStorageService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TenantStorageController extends Controller
{
    public function index(Tenant $tenant, TenantStorageService $storage): Response
    {
        $report = $storage->report($tenant);

        return Inertia::render('Landlord/Tenants/Storage', new TenantStorageProps(
            tenant: LandlordTenantData::fromModel($tenant),
            usage: array_map(
                static fn(array $row): StorageUsageData => new StorageUsageData(type: $row['type'], files: $row['files'], size: StorageUsageData::formatBytes($row['bytes'])),
                $report['usage'],
            ),
            orphanedFiles: array_slice($report['orphaned_files'], 0, TenantStorageProps::SHOWN_PATHS),
            orphanedCount: count($report['orphaned_files']),
            orphanedSize: StorageUsageData::formatBytes($report['orphaned_bytes']),
            missingFiles: array_slice($report['missing_files'], 0, TenantStorageProps::SHOWN_PATHS),
            missingCount: count($report['missing_files']),
        ));
    }

    public function cleanup(Tenant $tenant, TenantStorageService $storage, AuditLogRecorder $audit): RedirectResponse
    {
        $result = $audit->record($tenant->tenantId(), 'delete-orphaned-files', [], fn(): array => $storage->deleteOrphans($tenant));

        return back()->with('success', __('flash.tenants.storage_cleaned', ['count' => $result['orphaned_files_deleted']]));
    }
}
