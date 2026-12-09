<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\PermissionGroupData;
use App\Http\Inertia\Data\Tenant\RoleAbilities;
use App\Http\Inertia\Data\Tenant\RoleCloneProps;
use App\Http\Inertia\Data\Tenant\RoleData;
use App\Http\Inertia\Data\Tenant\RoleEditProps;
use App\Http\Inertia\Data\Tenant\RolePermissionsProps;
use App\Http\Inertia\Data\Tenant\RolesIndexProps;
use App\Http\Requests\IndexFilterRequest;
use App\Http\Requests\Tenant\PermissionsSyncRequest;
use App\Http\Requests\Tenant\RoleCloneRequest;
use App\Http\Requests\Tenant\RoleStoreRequest;
use App\Http\Requests\Tenant\RoleUpdateRequest;
use App\Models\Role;
use App\Models\Tenant\User;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Services\PermissionEscalationGuard;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RolesController extends Controller
{
    public function __construct(
        private readonly RoleRepository $repository,
        private readonly PermissionRepository $permissionRepository,
        private readonly PermissionEscalationGuard $permissionEscalationGuard,
    ) {}

    /**
     * @param array<int, string> $deniedPermissionNames
     */
    private function permissionGrantDeniedMessage(array $deniedPermissionNames): string
    {
        $shownNames = array_slice($deniedPermissionNames, 0, 5);
        $remaining = count($deniedPermissionNames) - count($shownNames);

        $permissionsText = implode(', ', $shownNames);
        if ($remaining > 0) {
            $permissionsText .= ' ' . __('flash.and_more_count', ['count' => $remaining]);
        }

        return __('flash.roles.permission_grant_denied', ['permissions' => $permissionsText]);
    }

    public function index(IndexFilterRequest $request, #[CurrentUser] User $actor): Response
    {
        $filters = $request->filters();
        $roles = $this->repository->allWithCounts($filters);

        /** @var list<int> $clonableRoleIds */
        $clonableRoleIds = array_values(array_map(intval(...), $this->permissionEscalationGuard->assignableRoles($actor, $roles)->modelKeys()));

        return Inertia::render('Tenant/Roles/Index', new RolesIndexProps(
            roles: array_values($roles->map(RoleData::fromModel(...))->all()),
            query: $filters['q'] ?? null,
            // Cloning copies every permission of the source role, so it is
            // only offered for roles the actor could have granted outright.
            clonableRoleIds: $clonableRoleIds,
            can: RoleAbilities::for($actor),
        ));
    }

    public function create(): Response
    {
        return Inertia::render('Tenant/Roles/Create');
    }

    public function store(RoleStoreRequest $request): RedirectResponse
    {
        $dto = $request->toDto();
        /** @var Role $role */
        $role = Role::create([
            'name' => $dto->name,
            'guard_name' => $dto->guardName,
        ]);

        activity()
            ->performedOn($role)
            ->causedBy($request->user())
            ->event('role.created')
            ->withProperties(['name' => $role->name])
            ->log('Role created');

        return redirect()
            ->route('roles.index')
            ->with('success', __('flash.roles.created'));
    }

    /**
     * Show the form for cloning a role together with its permissions.
     *
     * @param Role $role
     */
    public function createClone(Role $role): Response
    {
        return Inertia::render('Tenant/Roles/Clone', new RoleCloneProps(
            role: RoleData::fromModel($role->loadCount('permissions')),
        ));
    }

    /**
     * Create a new role carrying a copy of the source role's permissions.
     *
     * The copy goes through the escalation guard like any other grant, so an
     * actor cannot mint a role holding permissions they do not hold
     * themselves by cloning a more privileged one. Users are not copied.
     *
     * @param RoleCloneRequest $request
     * @param Role $role
     */
    public function storeClone(RoleCloneRequest $request, Role $role): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $role->load('permissions');

        /** @var array<int, int> $permissionIds */
        $permissionIds = array_map(intval(...), $role->permissions->modelKeys());

        $deniedPermissionNames = $this->permissionEscalationGuard->deniedPermissionNames($actor, $permissionIds, []);
        if ($deniedPermissionNames !== []) {
            return redirect()
                ->route('roles.clone', $role)
                ->withInput()
                ->with('error', $this->permissionGrantDeniedMessage($deniedPermissionNames));
        }

        $clone = DB::transaction(function () use ($request, $role): Role {
            /** @var Role $clone */
            $clone = Role::query()->create([
                'name' => $request->roleName(),
                'guard_name' => $role->guard_name,
            ]);
            $clone->syncPermissions($role->permissions);

            return $clone;
        });

        activity()
            ->performedOn($clone)
            ->causedBy($actor)
            ->event('role.cloned')
            ->withProperties([
                'name' => $clone->name,
                'source_role_id' => $role->id,
                'source_role_name' => $role->name,
                'permissions' => $role->permissions->pluck('name')->all(),
            ])
            ->log('Role cloned');

        return redirect()
            ->route('roles.edit', $clone)
            ->with('success', __('flash.roles.cloned', ['name' => $role->name]));
    }

    public function edit(Role $role, #[CurrentUser] User $actor): Response
    {
        return Inertia::render('Tenant/Roles/Edit', new RoleEditProps(
            role: RoleData::fromModel($role),
            can: RoleAbilities::for($actor),
        ));
    }

    public function update(RoleUpdateRequest $request, Role $role): RedirectResponse
    {
        $dto = $request->toDto();
        $role->update([
            'name' => $dto->name,
        ]);

        activity()
            ->performedOn($role)
            ->causedBy($request->user())
            ->event('role.updated')
            ->withProperties(['name' => $role->name])
            ->log('Role updated');

        return redirect()
            ->route('roles.index')
            ->with('success', __('flash.roles.updated'));
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->users()->count() > 0) {
            return redirect()
                ->route('roles.index')
                ->with('error', __('flash.roles.delete_blocked_users'));
        }

        activity()
            ->performedOn($role)
            ->causedBy(auth()->user())
            ->event('role.deleted')
            ->withProperties(['name' => $role->name])
            ->log('Role deleted');

        $role->delete();

        return redirect()
            ->route('roles.index')
            ->with('success', __('flash.roles.deleted'));
    }

    public function editPermissions(Request $request, Role $role): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $role->load('permissions');
        /** @var array<int, int> $currentPermissionIds */
        $currentPermissionIds = $role->permissions->modelKeys();
        $permissions = $this->permissionEscalationGuard->assignablePermissions($actor, $this->permissionRepository->allOrderedByName(), $currentPermissionIds);

        return Inertia::render('Tenant/Roles/Permissions', new RolePermissionsProps(
            role: RoleData::fromModel($role),
            permissionGroups: PermissionGroupData::groupsOf($permissions),
            selectedPermissionIds: array_values(array_map(intval(...), $currentPermissionIds)),
        ));
    }

    public function updatePermissions(PermissionsSyncRequest $request, Role $role): RedirectResponse
    {
        $dto = $request->toDto();

        /** @var User $actor */
        $actor = $request->user();

        /** @var array<int, int> $currentPermissionIds */
        $currentPermissionIds = $role->permissions()->pluck('permissions.id')->map(function ($id) {
            /** @var int|string $rawId */
            $rawId = $id;

            return intval($rawId);
        })->all();

        $deniedPermissionNames = $this->permissionEscalationGuard->deniedPermissionNames($actor, $dto->permissionIds, $currentPermissionIds);
        if ($deniedPermissionNames !== []) {
            return redirect()
                ->route('roles.permissions.edit', $role)
                ->with('error', $this->permissionGrantDeniedMessage($deniedPermissionNames));
        }

        DB::transaction(function () use ($dto, $role): void {
            if (! empty($dto->permissionIds)) {
                $permissions = $this->permissionRepository->findByIds(array_values($dto->permissionIds));
                $role->syncPermissions($permissions);
            } else {
                $role->syncPermissions([]);
            }
        });

        activity()
            ->performedOn($role)
            ->causedBy($request->user())
            ->event('role.permissions_synced')
            ->withProperties(['permissions' => $role->permissions()->pluck('name')->all()])
            ->log('Role permissions updated');

        return redirect()
            ->route('roles.edit', $role)
            ->with('success', __('flash.roles.permissions_updated'));
    }
}
