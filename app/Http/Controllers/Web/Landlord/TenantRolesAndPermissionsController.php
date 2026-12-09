<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Landlord;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Landlord\LandlordTenantData;
use App\Http\Inertia\Data\Landlord\TenantRoleData;
use App\Http\Inertia\Data\Landlord\TenantRolePermissionsProps;
use App\Http\Inertia\Data\Landlord\TenantRolesIndexProps;
use App\Http\Inertia\Data\Landlord\TenantUserData;
use App\Http\Inertia\Data\Landlord\TenantUserPermissionsProps;
use App\Http\Inertia\Data\Landlord\TenantUserRolesProps;
use App\Http\Inertia\Data\Landlord\TenantUsersIndexProps;
use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\PaginationData;
use App\Http\Inertia\Data\PermissionGroupData;
use App\Http\Requests\IndexFilterRequest;
use App\Http\Requests\Landlord\RolePermissionsSyncRequest;
use App\Http\Requests\Landlord\UserPermissionsSyncRequest;
use App\Http\Requests\Landlord\UserRolesSyncRequest;
use App\Models\Landlord\User as LandlordUser;
use App\Models\Role;
use App\Models\Tenant;
use App\Services\LandlordTenantAccessControlService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Landlord-side management of a tenant's Spatie roles/permissions, replacing
 * direct DB edits as the workaround for PermissionEscalationGuard-blocked
 * grants (see that class for the guard itself).
 *
 * This controller deliberately does NOT construct or call
 * PermissionEscalationGuard. That guard checks an acting user's own
 * getAllPermissions() against what they're trying to grant — but a landlord
 * (App\Models\Landlord\User) has no Spatie roles/permissions at all and isn't
 * a tenant-scoped actor, so the check is structurally inapplicable, not
 * merely skipped. Landlord is already a superset-trust actor in this system
 * (can migrate:fresh a tenant via TenantResetService, can impersonate any
 * tenant user via TenantImpersonationService), so granting any tenant
 * permission/role from here is consistent with that existing trust level.
 * Do not "fix" this by trying to adapt the guard for a landlord actor.
 */
class TenantRolesAndPermissionsController extends Controller
{
    public function __construct(private readonly LandlordTenantAccessControlService $accessControlService) {}

    public function roles(IndexFilterRequest $request, Tenant $tenant): Response
    {
        $filters = $request->filters();
        $roles = $this->accessControlService->listRoles($tenant, $filters);

        return Inertia::render('Landlord/Tenants/Roles/Index', new TenantRolesIndexProps(
            tenant: LandlordTenantData::fromModel($tenant),
            roles: array_values($roles->map(TenantRoleData::fromModel(...))->all()),
            query: $filters['q'] ?? null,
        ));
    }

    public function editRolePermissions(Tenant $tenant, int $role): Response
    {
        $roleModel = $this->accessControlService->findRole($tenant, $role);
        $permissions = $this->accessControlService->listPermissions($tenant);

        return Inertia::render('Landlord/Tenants/Roles/Permissions', new TenantRolePermissionsProps(
            tenant: LandlordTenantData::fromModel($tenant),
            role: TenantRoleData::fromModel($roleModel),
            permissionGroups: PermissionGroupData::groupsOf($permissions),
            selectedPermissionIds: self::ids($roleModel->permissions),
        ));
    }

    public function updateRolePermissions(RolePermissionsSyncRequest $request, Tenant $tenant, int $role): RedirectResponse
    {
        /** @var array<int, int|string> $rawPermissionIds */
        $rawPermissionIds = $request->validated('permissions', []);
        $permissionIds = array_map('intval', $rawPermissionIds);

        /** @var LandlordUser $causer */
        $causer = $request->user('landlord');

        $this->accessControlService->syncRolePermissions($tenant, $role, $permissionIds, $causer);

        return redirect()
            ->route('landlord.tenants.roles.permissions.edit', [$tenant, $role])
            ->with('success', __('flash.landlord.role_permissions_updated'));
    }

    public function users(Tenant $tenant, IndexFilterRequest $request): Response
    {
        $filters = $request->filters();
        $page = (int) $request->query('page', 1);
        $users = $this->accessControlService->listUsersPaginated($tenant, 15, $page, $filters);
        $roles = $this->accessControlService->listRoles($tenant);

        return Inertia::render('Landlord/Tenants/Users/Index', new TenantUsersIndexProps(
            tenant: LandlordTenantData::fromModel($tenant),
            users: array_values(array_map(TenantUserData::fromModel(...), $users->items())),
            pagination: PaginationData::fromPaginator($users),
            roles: array_values($roles->map(static fn(Role $role): OptionData => new OptionData(value: (string) $role->id, label: Str::headline($role->name)))->all()),
            query: $filters['q'] ?? null,
            roleId: isset($filters['role_id']) ? (int) $filters['role_id'] : null,
        ));
    }

    public function editUserRoles(Tenant $tenant, int $user): Response
    {
        $userModel = $this->accessControlService->findUser($tenant, $user);
        $roles = $this->accessControlService->listRoles($tenant);

        return Inertia::render('Landlord/Tenants/Users/Roles', new TenantUserRolesProps(
            tenant: LandlordTenantData::fromModel($tenant),
            user: TenantUserData::fromModel($userModel),
            roles: array_values($roles->map(TenantRoleData::fromModel(...))->all()),
            selectedRoleIds: self::ids($userModel->roles),
        ));
    }

    public function updateUserRoles(UserRolesSyncRequest $request, Tenant $tenant, int $user): RedirectResponse
    {
        /** @var array<int, int|string> $rawRoleIds */
        $rawRoleIds = $request->validated('roles', []);
        $roleIds = array_map('intval', $rawRoleIds);

        /** @var LandlordUser $causer */
        $causer = $request->user('landlord');

        $this->accessControlService->syncUserRoles($tenant, $user, $roleIds, $causer);

        return redirect()
            ->route('landlord.tenants.users.roles.edit', [$tenant, $user])
            ->with('success', __('flash.landlord.user_roles_updated'));
    }

    public function editUserPermissions(Tenant $tenant, int $user): Response
    {
        $userModel = $this->accessControlService->findUser($tenant, $user);
        $permissions = $this->accessControlService->listPermissions($tenant);

        return Inertia::render('Landlord/Tenants/Users/Permissions', new TenantUserPermissionsProps(
            tenant: LandlordTenantData::fromModel($tenant),
            user: TenantUserData::fromModel($userModel),
            permissionGroups: PermissionGroupData::groupsOf($permissions),
            selectedPermissionIds: self::ids($userModel->permissions),
        ));
    }

    public function updateUserPermissions(UserPermissionsSyncRequest $request, Tenant $tenant, int $user): RedirectResponse
    {
        /** @var array<int, int|string> $rawPermissionIds */
        $rawPermissionIds = $request->validated('permissions', []);
        $permissionIds = array_map('intval', $rawPermissionIds);

        /** @var LandlordUser $causer */
        $causer = $request->user('landlord');

        $this->accessControlService->syncUserPermissions($tenant, $user, $permissionIds, $causer);

        return redirect()
            ->route('landlord.tenants.users.permissions.edit', [$tenant, $user])
            ->with('success', __('flash.landlord.user_permissions_updated'));
    }

    /**
     * The ids of the given roles or permissions.
     *
     * @param iterable<Model> $models
     *
     * @return list<int>
     */
    private static function ids(iterable $models): array
    {
        $ids = [];
        foreach ($models as $model) {
            $key = $model->getKey();
            $ids[] = is_numeric($key) ? (int) $key : 0;
        }

        return $ids;
    }
}
