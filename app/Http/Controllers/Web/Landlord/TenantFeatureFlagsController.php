<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Landlord;

use App\Enums\FeatureFlag;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Landlord\BillingFlagComparisonData;
use App\Http\Inertia\Data\Landlord\FeatureFlagData;
use App\Http\Inertia\Data\Landlord\FeatureFlagsOverviewProps;
use App\Http\Inertia\Data\Landlord\FeatureFlagTenantData;
use App\Http\Inertia\Data\Landlord\LandlordTenantData;
use App\Http\Inertia\Data\Landlord\TenantBillingData;
use App\Http\Inertia\Data\Landlord\TenantEntitlementData;
use App\Http\Inertia\Data\Landlord\TenantFeatureFlagsProps;
use App\Http\Requests\Landlord\BulkFeatureFlagUpdateRequest;
use App\Http\Requests\Landlord\TenantBillingManagedUpdateRequest;
use App\Http\Requests\Landlord\TenantFeatureFlagUpdateRequest;
use App\Interfaces\FeatureFlagServiceInterface;
use App\Models\Tenant;
use App\Services\BillingEntitlementService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TenantFeatureFlagsController extends Controller
{
    public function __construct(
        private readonly FeatureFlagServiceInterface $featureFlagService,
        private readonly BillingEntitlementService $billing,
    ) {}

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
            billing: $this->billingData($tenant),
        ));
    }

    /** Hands the tenant to billing, or takes it back. */
    public function updateBillingManaged(TenantBillingManagedUpdateRequest $request, Tenant $tenant): RedirectResponse
    {
        $handedOver = $request->boolean('billing_managed');
        $this->billing->setHandedToBilling($tenant, $handedOver);

        return back()->with('success', __($handedOver ? 'flash.feature_flags.billing_managed_on' : 'flash.feature_flags.billing_managed_off'));
    }

    /** While billing manages the tenant only the flags billing doesn't set (the sign-in ones) change here. */
    public function update(TenantFeatureFlagUpdateRequest $request, Tenant $tenant): RedirectResponse
    {
        $rawFlags = $request->validated('flags', []);
        /** @var array<int, string> $enabledFlags */
        $enabledFlags = is_array($rawFlags) ? $rawFlags : [];

        $managed = $this->billing->manages($tenant);

        foreach (FeatureFlag::cases() as $flag) {
            if ($managed && $flag->isSetByBilling()) {
                continue;
            }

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

        // A change for everyone doesn't reach the tenants billing manages: they get billing's value back.
        if ($flag->isSetByBilling() && BillingEntitlementService::isEnabled()) {
            Tenant::query()->each(function (Tenant $tenant): void {
                if ($this->billing->manages($tenant)) {
                    $this->billing->apply($tenant);
                }
            });
        }

        return back()->with('success', __('flash.feature_flags.bulk_updated'));
    }

    private function billingData(Tenant $tenant): TenantBillingData
    {
        $entitlement = $this->billing->current($tenant);
        $managed = $this->billing->manages($tenant);
        $iamTenantId = $tenant->getAttribute('idp_tenant_id');
        $billingUrl = config()->string('billing.url');

        return new TenantBillingData(
            handedToBilling: $this->billing->isHandedToBilling($tenant),
            enabled: BillingEntitlementService::isEnabled(),
            managed: $managed,
            accountUrl: $billingUrl !== '' && is_string($iamTenantId) && $iamTenantId !== ''
                ? $billingUrl . '/accounts?' . http_build_query(['q' => $iamTenantId])
                : null,
            entitlement: $entitlement === null ? null : TenantEntitlementData::fromModel($entitlement),
            comparison: $entitlement === null ? [] : array_map(
                static fn(array $row): BillingFlagComparisonData => new BillingFlagComparisonData(
                    value: $row['flag']->value,
                    label: $row['flag']->label(),
                    billing: $row['billing'],
                    tenant: $row['tenant'],
                ),
                $this->billing->comparison($tenant, $entitlement),
            ),
            lockedFlags: $managed
                ? array_values(array_map(static fn(FeatureFlag $flag): string => $flag->value, array_filter(FeatureFlag::cases(), static fn(FeatureFlag $flag): bool => $flag->isSetByBilling())))
                : [],
        );
    }
}
