<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Landlord;

use App\Enums\FeatureFlag;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Landlord\FeatureFlagData;
use App\Http\Inertia\Data\Landlord\FeatureFlagsOverviewProps;
use App\Http\Inertia\Data\Landlord\FeatureFlagTenantData;
use App\Http\Inertia\Data\Landlord\LandlordTenantData;
use App\Http\Inertia\Data\Landlord\TenantFeatureFlagsProps;
use App\Http\Requests\Landlord\BulkFeatureFlagUpdateRequest;
use App\Http\Requests\Landlord\TenantFeatureFlagUpdateRequest;
use App\Interfaces\FeatureFlagServiceInterface;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TenantFeatureFlagsController extends Controller
{
    public function __construct(private readonly FeatureFlagServiceInterface $featureFlagService) {}

    public function overview(): Response
    {
        /** @var \Illuminate\Database\Eloquent\Collection<int, Tenant> $tenants */
        $tenants = Tenant::with('domains')->orderBy('id')->get();

        return Inertia::render('Landlord/FeatureFlags/Index', new FeatureFlagsOverviewProps(
            flags: array_map(static fn(FeatureFlag $flag): FeatureFlagData => FeatureFlagData::fromEnum($flag), FeatureFlag::cases()),
            tenants: array_values($tenants->map(FeatureFlagTenantData::fromModel(...))->all()),
        ));
    }

    public function index(Tenant $tenant): Response
    {
        $flags = $this->featureFlagService->getAll($tenant);

        return Inertia::render('Landlord/Tenants/FeatureFlags', new TenantFeatureFlagsProps(
            tenant: LandlordTenantData::fromModel($tenant),
            flags: array_map(
                static fn(FeatureFlag $flag): FeatureFlagData => FeatureFlagData::fromEnum($flag, (bool) ($flags[$flag->value] ?? false)),
                FeatureFlag::cases(),
            ),
        ));
    }

    public function update(TenantFeatureFlagUpdateRequest $request, Tenant $tenant): RedirectResponse
    {
        $rawFlags = $request->validated('flags', []);
        /** @var array<int, string> $enabledFlags */
        $enabledFlags = is_array($rawFlags) ? $rawFlags : [];

        foreach (FeatureFlag::cases() as $flag) {
            if (in_array($flag->value, $enabledFlags, true)) {
                $this->featureFlagService->activate($flag, $tenant);
            } else {
                $this->featureFlagService->deactivate($flag, $tenant);
            }
        }

        return back()->with('success', __('flash.feature_flags.updated'));
    }

    public function bulkUpdate(BulkFeatureFlagUpdateRequest $request): RedirectResponse
    {
        $rawFlag = $request->validated('flag');
        $flag = FeatureFlag::from(is_string($rawFlag) ? $rawFlag : '');

        if ($request->validated('action') === 'enable') {
            $this->featureFlagService->activateForAll($flag);
        } else {
            $this->featureFlagService->deactivateForAll($flag);
        }

        return back()->with('success', __('flash.feature_flags.bulk_updated'));
    }
}
