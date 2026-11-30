<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexFilterRequest;
use App\Http\Requests\Tenant\StaffStoreRequest;
use App\Http\Requests\Tenant\StaffUpdateRequest;
use App\Models\Tenant\Staff;
use App\Models\Tenant\User;
use App\Repositories\BranchRepository;
use App\Repositories\DepartmentRepository;
use App\Repositories\PositionRepository;
use App\Repositories\RoleRepository;
use App\Repositories\StaffRepository;
use App\Services\BranchScopeService;
use App\Services\PermissionEscalationGuard;
use App\Services\StaffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function __construct(
        private readonly StaffService $service,
        private readonly StaffRepository $repository,
        private readonly DepartmentRepository $departmentRepository,
        private readonly PositionRepository $positionRepository,
        private readonly BranchRepository $branchRepository,
        private readonly RoleRepository $roleRepository,
        private readonly BranchScopeService $branchScope,
        private readonly PermissionEscalationGuard $permissionEscalationGuard,
    ) {}

    public function index(IndexFilterRequest $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $request->filters();
        $allowedBranchIds = $this->branchScope->allowedBranchIds($user);
        $staff = $this->repository->allWithRelations($allowedBranchIds, $filters);
        $departments = $this->departmentRepository->allOrderedByName();
        $positions = $this->positionRepository->allOrderedByName();
        $branches = $this->branchRepository->allByIdsOrderedByName($allowedBranchIds);

        return view('tenant.staff.index', compact('staff', 'filters', 'departments', 'positions', 'branches'));
    }

    public function create(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $departments = $this->departmentRepository->allOrderedByName();
        $positions = $this->positionRepository->allOrderedByName();
        $branches = $this->branchRepository->allOrderedByName();
        // Roles here go onto a brand-new login, so only the ones the actor could grant are offered.
        $roles = $this->permissionEscalationGuard->assignableRoles($user, $this->roleRepository->allOrderedByName());
        $unlinkedUsers = $this->repository->unlinkedUsers();

        return view('tenant.staff.create', compact('departments', 'positions', 'branches', 'roles', 'unlinkedUsers'));
    }

    public function store(StaffStoreRequest $request): RedirectResponse
    {
        $this->service->create($request->toDto(), $request->user());

        return redirect()->route('staff.index')->with('success', __('flash.staff.created'));
    }

    public function edit(Request $request, Staff $staff): View
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeBranchAccess($staff, $user);

        $departments = $this->departmentRepository->allOrderedByName();
        $positions = $this->positionRepository->allOrderedByName();
        $branches = $this->branchRepository->allOrderedByName();
        $roles = $this->permissionEscalationGuard->assignableRoles($user, $this->roleRepository->allOrderedByName());
        $unlinkedUsers = $staff->user_id === null ? $this->repository->unlinkedUsers() : collect();

        return view('tenant.staff.edit', compact('staff', 'departments', 'positions', 'branches', 'roles', 'unlinkedUsers'));
    }

    public function show(Request $request, Staff $staff): View
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeBranchAccess($staff, $user);

        $staff->load('user');

        return view('tenant.staff.show', compact('staff'));
    }

    public function update(StaffUpdateRequest $request, Staff $staff): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeBranchAccess($staff, $user);

        $this->service->update($staff, $request->toDto(), $user);

        return redirect()->route('staff.index')->with('success', __('flash.staff.updated'));
    }

    public function destroy(Request $request, Staff $staff): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeBranchAccess($staff, $user);

        $this->service->delete($staff, $user);

        return redirect()->route('staff.index')->with('success', __('flash.staff.deleted'));
    }

    private function authorizeBranchAccess(Staff $staff, User $user): void
    {
        abort_unless(
            $staff->branch_id === null || in_array($staff->branch_id, $this->branchScope->allowedBranchIds($user), true),
            403,
        );
    }
}
