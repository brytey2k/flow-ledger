<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Landlord;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Landlord\LandlordTenantData;
use App\Http\Inertia\Data\Landlord\TenantAnnouncementsProps;
use App\Http\Requests\Landlord\TenantAnnouncementRequest;
use App\Models\Tenant;
use App\Services\AuditLogRecorder;
use App\Services\TenantAnnouncementService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TenantAnnouncementsController extends Controller
{
    public function edit(Tenant $tenant, TenantAnnouncementService $announcements): Response
    {
        $settings = $announcements->get($tenant);

        return Inertia::render('Landlord/Tenants/Announcements', new TenantAnnouncementsProps(
            tenant: LandlordTenantData::fromModel($tenant),
            announcementMessage: $settings['announcement_message'],
            announcementLevel: $settings['announcement_level'],
            maintenanceMode: $settings['maintenance_mode'],
            maintenanceMessage: $settings['maintenance_message'],
        ));
    }

    public function update(TenantAnnouncementRequest $request, Tenant $tenant, TenantAnnouncementService $announcements, AuditLogRecorder $audit): RedirectResponse
    {
        /** @var array{announcement_message?: string|null, announcement_level?: string|null, maintenance_mode?: bool|null, maintenance_message?: string|null} $data */
        $data = $request->validated();
        $data['maintenance_mode'] = $request->boolean('maintenance_mode');

        $audit->record($tenant->tenantId(), 'update-announcements', $data, function () use ($announcements, $tenant, $data): array {
            $announcements->update($tenant, $data);

            return ['maintenance_mode' => (int) $data['maintenance_mode']];
        });

        return back()->with('success', __('flash.tenants.announcements_updated'));
    }
}
