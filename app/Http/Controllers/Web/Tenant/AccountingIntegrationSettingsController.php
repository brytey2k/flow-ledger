<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Enums\Tenant\LedgerAccountRole;
use App\Enums\Tenant\LedgerPostingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\AccountingIntegrationSettingsRequest;
use App\Http\Requests\Tenant\SearchBusinessAccountsRequest;
use App\Models\Tenant\AccountingAccountMapping;
use App\Models\Tenant\LedgerPosting;
use App\Repositories\BranchRepository;
use App\Repositories\CostCodeRepository;
use App\Services\AccountingAccountCatalog;
use App\Services\AccountingIntegrationService;
use App\Services\AccountingSettingsService;
use App\Services\AccountingTenantResource;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;

class AccountingIntegrationSettingsController extends Controller
{
    public function __construct(
        private readonly AccountingIntegrationService $integration,
        private readonly SettingsService $settings,
    ) {}

    public function edit(BranchRepository $branches, CostCodeRepository $costCodes, AccountingTenantResource $resource): View
    {
        abort_unless($this->integration->isOffered(), 404);

        $mappings = AccountingAccountMapping::query()->get();

        return view('tenant.accounting.settings', [
            'settings' => $this->settings->getAccountingIntegrationSettings(),
            'resource' => $resource->current(),
            'tenantRoles' => AccountingIntegrationSettingsRequest::TENANT_ROLES,
            'tenantMappings' => $mappings->whereNull('mappable_id')->keyBy(fn(AccountingAccountMapping $mapping): string => $mapping->role->value),
            'branches' => $branches->allOrderedByName(),
            'branchMappings' => $mappings->where('role', LedgerAccountRole::BranchCash)->keyBy('mappable_id'),
            'costCodes' => $costCodes->allWithDepartment(),
            'costCodeMappings' => $mappings->where('role', LedgerAccountRole::Expense)->keyBy('mappable_id'),
            'waitingOnAccounts' => LedgerPosting::query()->where('status', LedgerPostingStatus::AwaitingMapping)->count(),
        ]);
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
