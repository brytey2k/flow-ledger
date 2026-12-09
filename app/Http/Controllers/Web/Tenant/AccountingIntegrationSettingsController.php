<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Enums\Tenant\LedgerAccountRole;
use App\Enums\Tenant\LedgerPostingStatus;
use App\Enums\Tenant\PermissionKey;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Tenant\AccountingRecordAccountData;
use App\Http\Inertia\Data\Tenant\AccountingRoleAccountData;
use App\Http\Inertia\Data\Tenant\AccountingSettingsProps;
use App\Http\Inertia\Data\Tenant\BusinessAccountData;
use App\Http\Requests\Tenant\AccountingIntegrationSettingsRequest;
use App\Http\Requests\Tenant\SearchBusinessAccountsRequest;
use App\Models\Tenant\AccountingAccountMapping;
use App\Models\Tenant\Branch;
use App\Models\Tenant\CostCode;
use App\Models\Tenant\Department;
use App\Models\Tenant\LedgerPosting;
use App\Models\Tenant\User;
use App\Repositories\BranchRepository;
use App\Repositories\CostCodeRepository;
use App\Services\AccountingAccountCatalog;
use App\Services\AccountingIntegrationService;
use App\Services\AccountingSettingsService;
use App\Services\AccountingTenantResource;
use App\Services\SettingsService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class AccountingIntegrationSettingsController extends Controller
{
    public function __construct(
        private readonly AccountingIntegrationService $integration,
        private readonly SettingsService $settings,
    ) {}

    public function edit(BranchRepository $branches, CostCodeRepository $costCodes, AccountingTenantResource $resource, #[CurrentUser] User $user): Response
    {
        abort_unless($this->integration->isOffered(), 404);

        $settings = $this->settings->getAccountingIntegrationSettings();
        $mappings = AccountingAccountMapping::query()->get();
        $tenantMappings = $mappings->whereNull('mappable_id')->keyBy(fn(AccountingAccountMapping $mapping): string => $mapping->role->value);
        $branchMappings = $mappings->where('role', LedgerAccountRole::BranchCash)->keyBy('mappable_id');
        $costCodeMappings = $mappings->where('role', LedgerAccountRole::Expense)->keyBy('mappable_id');

        return Inertia::render('Tenant/Accounting/Settings', new AccountingSettingsProps(
            enabled: $settings['enabled'],
            baseUrl: $settings['base_url'],
            liveFrom: $settings['live_from'],
            resource: $resource->current(),
            organisationAccounts: array_map(
                static fn(LedgerAccountRole $role): AccountingRoleAccountData => new AccountingRoleAccountData(
                    role: $role,
                    account: BusinessAccountData::fromMapping($tenantMappings->get($role->value)),
                ),
                AccountingIntegrationSettingsRequest::TENANT_ROLES,
            ),
            branchAccounts: array_values($branches->allOrderedByName()->map(
                static fn(Branch $branch): AccountingRecordAccountData => new AccountingRecordAccountData(
                    id: $branch->id,
                    label: $branch->name,
                    department: null,
                    account: BusinessAccountData::fromMapping($branchMappings->get($branch->id)),
                ),
            )->all()),
            costCodeAccounts: array_values($costCodes->allWithDepartment()->map(
                static function (CostCode $costCode) use ($costCodeMappings): AccountingRecordAccountData {
                    /** @var Department|null $department the cost code's department may since have been removed */
                    $department = $costCode->department;

                    return new AccountingRecordAccountData(
                        id: $costCode->id,
                        label: "{$costCode->code} · {$costCode->name}",
                        department: $department?->name,
                        account: BusinessAccountData::fromMapping($costCodeMappings->get($costCode->id)),
                    );
                },
            )->all()),
            waitingOnAccounts: LedgerPosting::query()->where('status', LedgerPostingStatus::AwaitingMapping)->count(),
            canViewPostings: $user->can(PermissionKey::ViewLedgerPostings->value),
        ));
    }

    public function update(AccountingIntegrationSettingsRequest $request, AccountingSettingsService $service): RedirectResponse
    {
        abort_unless($this->integration->isOffered(), 404);

        $service->save($request->settings(), $request->picks());

        return redirect()->route('accounting-integration.edit')->with('success', __('accounting.settings.saved'));
    }

    public function accounts(SearchBusinessAccountsRequest $request, AccountingAccountCatalog $catalog): JsonResponse
    {
        abort_unless($this->integration->isOffered(), 404);

        try {
            return response()->json(['data' => $catalog->search($request->string('base_url')->toString(), $request->string('search')->toString())]);
        } catch (RuntimeException) {
            return response()->json(['message' => __('accounting.settings.lookup_failed')], 503);
        }
    }

    public function test(AccountingAccountCatalog $catalog): RedirectResponse
    {
        abort_unless($this->integration->isOffered(), 404);

        $back = redirect()->route('accounting-integration.edit');
        $baseUrl = $this->settings->getAccountingIntegrationSettings()['base_url'];
        if ($baseUrl === null) {
            return $back->with('error', __('accounting.settings.test_needs_url'));
        }

        try {
            $catalog->check($baseUrl);
        } catch (RuntimeException $exception) {
            return $back->with('error', __('accounting.settings.test_failed', ['reason' => $exception->getMessage()]));
        }

        return $back->with('success', __('accounting.settings.test_passed'));
    }
}
