<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Enums\Tenant\StaffStatus;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\Tenant\StaffAbilities;
use App\Http\Inertia\Data\Tenant\StaffCreateProps;
use App\Http\Inertia\Data\Tenant\StaffData;
use App\Http\Inertia\Data\Tenant\StaffEditProps;
use App\Http\Inertia\Data\Tenant\StaffFiltersData;
use App\Http\Inertia\Data\Tenant\StaffFormOptionsData;
use App\Http\Inertia\Data\Tenant\StaffIndexProps;
use App\Http\Inertia\Data\Tenant\StaffListItemData;
use App\Http\Inertia\Data\Tenant\StaffShowProps;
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
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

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

    public function index(IndexFilterRequest $request, #[CurrentUser] User $user): Response
    {
        $filters = $request->filters();
        $allowedBranchIds = $this->branchScope->allowedBranchIds($user);
        $staff = $this->repository->allWithRelations($allowedBranchIds, $filters);
        $branches = $this->branchRepository->allByIdsOrderedByName($allowedBranchIds);

        return Inertia::render('Tenant/Staff/Index', new StaffIndexProps(
            staff: array_values($staff->map(StaffListItemData::fromModel(...))->all()),
            filters: new StaffFiltersData(
                query: $filters['q'] ?? null,
                departmentId: isset($filters['department_id']) ? (int) $filters['department_id'] : null,
                positionId: isset($filters['position_id']) ? (int) $filters['position_id'] : null,
                branchId: isset($filters['branch_id']) ? (int) $filters['branch_id'] : null,
            ),
            departments: $this->namedOptions($this->departmentRepository->allOrderedByName()),
            positions: $this->namedOptions($this->positionRepository->allOrderedByName()),
            branches: array_values($branches->map(static fn(string $name, int $id): OptionData => new OptionData((string) $id, $name))->all()),
            can: StaffAbilities::for($user),
        ));
    }

    public function create(#[CurrentUser] User $user): Response
    {
        return Inertia::render('Tenant/Staff/Create', new StaffCreateProps(
            options: $this->formOptions($user, $this->repository->unlinkedUsers()),
        ));
    }

    public function store(StaffStoreRequest $request): RedirectResponse
    {
        $this->service->create($request->toDto(), $request->user());

        return redirect()->route('staff.index')->with('success', __('flash.staff.created'));
    }

    public function edit(Staff $staff, #[CurrentUser] User $user): Response
    {
        $this->authorizeBranchAccess($staff, $user);

        $staff->load(['department', 'branch', 'user']);
        $unlinkedUsers = $staff->user_id === null ? $this->repository->unlinkedUsers() : new Collection();

        return Inertia::render('Tenant/Staff/Edit', new StaffEditProps(
            staff: StaffData::fromModel($staff),
            options: $this->formOptions($user, $unlinkedUsers),
            can: StaffAbilities::for($user),
        ));
    }

    public function show(Staff $staff, #[CurrentUser] User $user): Response
    {
        $this->authorizeBranchAccess($staff, $user);

        $staff->load(['department', 'branch', 'user']);

        return Inertia::render('Tenant/Staff/Show', new StaffShowProps(
            staff: StaffData::fromModel($staff),
            can: StaffAbilities::for($user),
        ));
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

        if ($staff->isLinkedToEaziHr()) {
            return redirect()->route('staff.show', $staff)->with('error', __('flash.staff.delete_blocked_eazi_hr'));
        }

        $this->service->delete($staff, $user);

        return redirect()->route('staff.index')->with('success', __('flash.staff.deleted'));
    }

    /**
     * The choices of the staff form. Branches are only those the user may place staff in (the service refuses any
     * other), and roles only those the user may grant, since they go onto a login the form can create.
     *
     * @param User $user
     * @param Collection<int, User> $unlinkedUsers
     */
    private function formOptions(User $user, Collection $unlinkedUsers): StaffFormOptionsData
    {
        $branches = $this->branchRepository->allByIdsOrderedByName($this->branchScope->allowedBranchIds($user));

        return new StaffFormOptionsData(
            departments: $this->namedOptions($this->departmentRepository->allOrderedByName()),
            positions: $this->namedOptions($this->positionRepository->allOrderedByName()),
            branches: array_values($branches->map(static fn(string $name, int $id): OptionData => new OptionData((string) $id, $name))->all()),
            roles: $this->namedOptions($this->permissionEscalationGuard->assignableRoles($user, $this->roleRepository->allOrderedByName())),
            unlinkedUsers: array_values($unlinkedUsers->map(static fn(User $unlinked): OptionData => new OptionData((string) $unlinked->id, "{$unlinked->name} — {$unlinked->email}"))->all()),
            statuses: array_map(static fn(StaffStatus $status): OptionData => new OptionData($status->value, $status->label()), StaffStatus::cases()),
        );
    }

    /**
     * @param iterable<Model> $models models with an `id` and a `name`
     *
     * @return list<OptionData>
     */
    private function namedOptions(iterable $models): array
    {
        $options = [];

        foreach ($models as $model) {
            $key = $model->getKey();
            $name = $model->getAttribute('name');
            $options[] = new OptionData(is_scalar($key) ? (string) $key : '', is_string($name) ? $name : '');
        }

        return $options;
    }

    private function authorizeBranchAccess(Staff $staff, User $user): void
    {
        abort_unless(
            $staff->branch_id === null || in_array($staff->branch_id, $this->branchScope->allowedBranchIds($user), true),
            403,
        );
    }
}
