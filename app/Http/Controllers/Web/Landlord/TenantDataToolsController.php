<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Landlord;

use App\Enums\AuditLogStatus;
use App\Enums\TenantDataTool;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Landlord\DataToolData;
use App\Http\Inertia\Data\Landlord\DataToolPreviewData;
use App\Http\Inertia\Data\Landlord\DataToolRunData;
use App\Http\Inertia\Data\Landlord\LandlordTenantData;
use App\Http\Inertia\Data\Landlord\TenantDataToolsProps;
use App\Http\Requests\Landlord\TenantDataToolRequest;
use App\Jobs\RunTenantDataToolJob;
use App\Models\Landlord\AuditLog;
use App\Models\Tenant;
use App\Services\AuditLogRecorder;
use App\Services\TenantDataToolService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantDataToolsController extends Controller
{
    public function index(Request $request, Tenant $tenant): Response
    {
        return Inertia::render('Landlord/Tenants/DataTools', new TenantDataToolsProps(
            tenant: LandlordTenantData::fromModel($tenant),
            confirmName: $this->resolveTenantName($tenant),
            hasActiveRun: $this->hasActiveRun($tenant),
            tools: array_map(DataToolData::fromEnum(...), TenantDataTool::cases()),
            preview: DataToolPreviewData::fromSession($request->session()->get('preview')),
            recentRuns: array_values(AuditLog::where('tenant_id', $tenant->getTenantKey())->latest('id')->limit(15)->get()->map(DataToolRunData::fromModel(...))->all()),
        ));
    }

    public function preview(TenantDataToolRequest $request, Tenant $tenant, TenantDataTool $tool, TenantDataToolService $service): RedirectResponse
    {
        try {
            $counts = $service->preview($tenant, $tool, $request->filters());
        } catch (LogicException $exception) {
            return redirect()->route('landlord.tenants.data-tools.index', $tenant)->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('landlord.tenants.data-tools.index', $tenant)
            ->withInput()
            ->with('preview', ['tool' => $tool->value, 'counts' => $counts]);
    }

    public function run(TenantDataToolRequest $request, Tenant $tenant, TenantDataTool $tool, TenantDataToolService $service): RedirectResponse
    {
        $back = redirect()->route('landlord.tenants.data-tools.index', $tenant);

        try {
            $service->ensureAllowed($tenant, $tool);
        } catch (LogicException $exception) {
            return $back->withInput()->with('error', $exception->getMessage());
        }

        if ($tool->isDestructive()) {
            $provided = trim($request->string('confirm_tenant_name')->toString());

            if (strcasecmp($provided, $this->resolveTenantName($tenant)) !== 0) {
                return $back->withInput()->with('error', __('flash.tenants.data_tool_confirm_mismatch'));
            }
        }

        if ($this->hasActiveRun($tenant)) {
            return $back->withInput()->with('error', __('flash.tenants.data_tool_already_running'));
        }

        $user = Auth::guard('landlord')->user();

        $auditLog = AuditLog::create([
            'landlord_user_id' => $user?->getAuthIdentifier(),
            'landlord_user_email' => $user instanceof \App\Models\Landlord\User ? $user->email : null,
            'tenant_id' => $tenant->tenantId(),
            'action' => $tool->value,
            'status' => AuditLogStatus::Queued,
            'filters' => $request->filters()->toArray(),
        ]);

        dispatch(new RunTenantDataToolJob($auditLog->id));

        return $back->with('success', __('flash.tenants.data_tool_queued'));
    }

    public function download(Tenant $tenant, AuditLog $auditLog, AuditLogRecorder $audit): StreamedResponse
    {
        abort_unless(
            $auditLog->tenant_id === $tenant->tenantId()
                && $auditLog->artifact_path !== null
                && Storage::disk('local')->exists($auditLog->artifact_path),
            404,
        );

        $path = $auditLog->artifact_path;
        $audit->record($auditLog->tenant_id, 'download-export', ['audit_log_id' => $auditLog->id], static fn(): array => ['downloads' => 1]);

        return Storage::disk('local')->download($path, sprintf('%s-export-%s.zip', $auditLog->tenant_id, $auditLog->created_at?->format('Ymd-His')));
    }

    private function hasActiveRun(Tenant $tenant): bool
    {
        return AuditLog::where('tenant_id', $tenant->getTenantKey())
            ->whereIn('status', [AuditLogStatus::Queued, AuditLogStatus::Running])
            ->where('created_at', '>=', now()->subHour())
            ->exists();
    }

    private function resolveTenantName(Tenant $tenant): string
    {
        $name = $tenant->getAttribute('name');

        return is_string($name) && $name !== '' ? $name : $tenant->tenantId();
    }
}
