<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\Tenant\RetirementReminderSettingsData;
use App\Http\Inertia\Data\Tenant\SettingsIndexProps;
use App\Http\Inertia\Data\Tenant\SettingsLogosData;
use App\Http\Requests\Tenant\SettingsUpdateRequest;
use App\Models\Role;
use App\Models\Tenant\Branch;
use App\Models\Tenant\CostCode;
use App\Models\Tenant\Department;
use App\Models\Tenant\Staff;
use App\Repositories\BranchRepository;
use App\Repositories\CostCodeRepository;
use App\Repositories\RoleRepository;
use App\Services\EaziHr\EaziHrConnection;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function __construct(
        private readonly SettingsService $settingsService,
        private readonly CostCodeRepository $costCodeRepository,
        private readonly RoleRepository $roleRepository,
        private readonly BranchRepository $branchRepository,
        private readonly EaziHrConnection $eaziHr,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Tenant/Settings/Index', new SettingsIndexProps(
            logos: new SettingsLogosData(
                lightUrl: $this->settingsService->getLightLogoUrl(),
                darkUrl: $this->settingsService->getDarkLogoUrl(),
                smallUrl: $this->settingsService->getSmallLogoUrl(),
            ),
            costCodes: array_values($this->costCodeRepository->allWithDepartment()->map(
                static function (CostCode $costCode): OptionData {
                    $department = self::departmentOf($costCode);

                    return new OptionData(
                        value: (string) $costCode->id,
                        label: "{$costCode->code} — {$costCode->name}" . ($department === null ? '' : " ({$department->name})"),
                    );
                },
            )->all()),
            defaultAdvanceCostCodeId: $this->settingsService->getDefaultAdvanceCostCodeId(),
            requireExpenseSourceDocuments: $this->settingsService->isExpenseSourceDocumentRequired(),
            requireRetirementSourceDocuments: $this->settingsService->isRetirementSourceDocumentRequired(),
            retirementReminders: RetirementReminderSettingsData::fromSettings($this->settingsService->getRetirementReminderSettings()),
            roles: array_values($this->roleRepository->allOrderedByName()->map(
                static fn(Role $role): OptionData => new OptionData(value: (string) $role->id, label: $role->name),
            )->all()),
            branches: array_values($this->branchRepository->allOrderedByName()->map(
                static fn(Branch $branch): OptionData => new OptionData(value: (string) $branch->id, label: $branch->name),
            )->all()),
            ssoDefaultBranchId: $this->settingsService->getSsoDefaultBranchId(),
            ssoStaffRoleName: $this->settingsService->getSsoStaffRoleName(),
            eaziHrStaffSync: $this->settingsService->isEaziHrStaffSyncEnabled(),
            eaziHrConfigured: config()->string('eazi-hr.client_id') !== '',
            eaziHrLinkedStaff: Staff::query()->whereNotNull('eazi_hr_id')->count(),
            eaziHrState: $this->eaziHr->state()->value,
            eaziHrUnlinkedStaff: $this->eaziHr->unlinkedStaffCount(),
        ));
    }

    public function update(SettingsUpdateRequest $request): RedirectResponse
    {
        if ($request->boolean('remove_logo_light')) {
            $this->settingsService->removeLightLogo();
        } elseif ($request->hasFile('logo_light')) {
            $this->settingsService->storeLightLogo($request->file('logo_light'));
        }

        if ($request->boolean('remove_logo_dark')) {
            $this->settingsService->removeDarkLogo();
        } elseif ($request->hasFile('logo_dark')) {
            $this->settingsService->storeDarkLogo($request->file('logo_dark'));
        }

        if ($request->boolean('remove_logo_small')) {
            $this->settingsService->removeSmallLogo();
        } elseif ($request->hasFile('logo_small')) {
            $this->settingsService->storeSmallLogo($request->file('logo_small'));
        }

        if ($request->has('default_advance_cost_code_id')) {
            $rawCostCodeId = $request->integer('default_advance_cost_code_id');
            $this->settingsService->setDefaultAdvanceCostCode($rawCostCodeId ?: null);
        }

        $this->settingsService->setRequireExpenseSourceDocuments($request->boolean('require_expense_source_documents'));
        $this->settingsService->setRequireRetirementSourceDocuments($request->boolean('require_retirement_source_documents'));

        $this->settingsService->setRetirementReminderSettings([
            'grace_period_days' => $request->integer('retirement_reminder_grace_period_days', 7),
            'frequency_days' => $request->integer('retirement_reminder_frequency_days', 7),
            'notify_submitter' => $request->boolean('retirement_reminder_notify_submitter'),
            'notify_approvers' => $request->boolean('retirement_reminder_notify_approvers'),
            'notify_role_ids' => array_values(array_map(static fn(mixed $v): int => is_scalar($v) ? (int) $v : 0, (array) $request->input('retirement_reminder_notify_role_ids', []))),
        ]);

        if ($request->has('sso_default_branch_id')) {
            $rawBranchId = $request->integer('sso_default_branch_id');
            $this->settingsService->setSsoDefaultBranch($rawBranchId ?: null);
        }

        if ($request->has('sso_staff_role_name')) {
            $roleName = $request->string('sso_staff_role_name')->trim()->toString();
            $this->settingsService->setSsoStaffRoleName($roleName ?: null);
        }

        if ($request->has('eazi_hr_staff_sync')) {
            $this->settingsService->setEaziHrStaffSyncEnabled($request->boolean('eazi_hr_staff_sync'));
        }

        return redirect()->route('settings.index')->with('success', __('flash.settings.updated'));
    }

    /**
     * The cost code's department, which may since have been removed.
     *
     * @param CostCode $costCode
     */
    private static function departmentOf(CostCode $costCode): Department|null
    {
        /** @var Department|null $department */
        $department = $costCode->department;

        return $department;
    }
}
