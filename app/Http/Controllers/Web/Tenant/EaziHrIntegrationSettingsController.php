<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Tenant\EaziHrSettingsProps;
use App\Http\Requests\Tenant\EaziHrIntegrationSettingsRequest;
use App\Models\Tenant\Staff;
use App\Services\EaziHrIntegrationService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class EaziHrIntegrationSettingsController extends Controller
{
    public function __construct(
        private readonly EaziHrIntegrationService $integration,
        private readonly SettingsService $settings,
    ) {}

    public function edit(): Response
    {
        abort_unless($this->integration->isOffered(), 404);

        $settings = $this->settings->getEaziHrIntegrationSettings();

        return Inertia::render('Tenant/EaziHr/Settings', new EaziHrSettingsProps(
            enabled: $settings['enabled'],
            clientId: $settings['client_id'],
            baseUrl: $settings['base_url'],
            resource: $this->integration->resource(),
            employeesEndpoint: url('/api/v1/integrations/eazi-hr/employees') . '/{external_id}',
            linkedStaff: Staff::query()->whereNotNull('eazi_hr_id')->count(),
        ));
    }

    public function update(EaziHrIntegrationSettingsRequest $request): RedirectResponse
    {
        abort_unless($this->integration->isOffered(), 404);

        $this->settings->setEaziHrIntegrationSettings($request->settings());

        return redirect()->route('eazi-hr-integration.edit')->with('success', __('eazi_hr.settings.saved'));
    }
}
