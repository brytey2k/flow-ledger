<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Prevents a user from granting (directly, or via a role) a permission they
 * do not themselves hold — whether the target is their own account, an
 * existing account, or a brand-new account they are creating.
 *
 * Only newly granted permissions are checked: permissions the target already
 * has are left alone even if the acting user lacks them, so a no-op resubmit
 * of a form that pre-fills the target's current grants is never blocked.
 */
class PermissionEscalationGuard
{
    /**
     * Returns the permission names that syncing $requestedPermissionIds onto
     * the target would newly grant, but which the acting user does not
     * currently hold. An empty array means the sync is safe to apply.
     *
     * @param User $actor
     * @param array<int, int> $requestedPermissionIds
     * @param array<int, int> $currentPermissionIds
     *
     * @return array<int, string>
     */
    public function deniedPermissionNames(User $actor, array $requestedPermissionIds, array $currentPermissionIds): array
    {
        $newlyGrantedIds = array_diff($requestedPermissionIds, $currentPermissionIds);

        if ($newlyGrantedIds === []) {
            return [];
        }

        /** @var array<int, string> $newlyGrantedNames */
        $newlyGrantedNames = Permission::query()->whereIn('id', $newlyGrantedIds)->pluck('name')->all();

        return $this->namesNotHeldBy($actor, $newlyGrantedNames);
    }

    /**
     * Returns the permission names that assigning $requestedRoleIds to the
     * target would newly grant (via those roles' permissions), but which the
     * acting user does not currently hold. An empty array means the
     * assignment is safe to apply.
     *
     * @param User $actor
     * @param array<int, int> $requestedRoleIds
     * @param array<int, int> $currentRoleIds
     *
     * @return array<int, string>
     */
    public function deniedPermissionNamesForRoles(User $actor, array $requestedRoleIds, array $currentRoleIds): array
    {
        $newlyGrantedRoleIds = array_diff($requestedRoleIds, $currentRoleIds);

        if ($newlyGrantedRoleIds === []) {
            return [];
        }

        $roles = Role::query()
            ->whereIn('id', $newlyGrantedRoleIds)
            ->with('permissions:id,name')
            ->get();

        /** @var array<int, string> $newlyGrantedNames */
        $newlyGrantedNames = $roles
            ->flatMap(fn(Role $role) => $role->permissions->pluck('name'))
            ->unique()
            ->values()
            ->all();

        return $this->namesNotHeldBy($actor, $newlyGrantedNames);
    }

    /**
     * Whether the acting user may change another account's identity or roles: only when every
     * permission the target holds is also held by the actor. Users may always edit themselves.
     *
     * @param User $actor
     * @param User $target
     */
    public function actorMayManage(User $actor, User $target): bool
    {
        if ($actor->is($target)) {
            return true;
        }

        /** @var array<int, string> $targetPermissionNames */
        $targetPermissionNames = $target->getAllPermissions()->pluck('name')->all();

        return $this->namesNotHeldBy($actor, $targetPermissionNames) === [];
    }

    /**
     * Narrows $roles to the ones a role picker should offer the acting user:
     * roles whose every permission the actor holds (the same rule
     * deniedPermissionNamesForRoles() and a role clone apply), plus the roles in
     * $currentRoleIds (what the target already has), which are never checked
     * on save and so must stay on the form to be kept.
     *
     * @param User $actor
     * @param Collection<int, Role> $roles
     * @param array<int, int> $currentRoleIds
     *
     * @return Collection<int, Role>
     */
    public function assignableRoles(User $actor, Collection $roles, array $currentRoleIds = []): Collection
    {
        $roles->loadMissing('permissions:id,name');
        $actorPermissionNames = $this->permissionNamesHeldBy($actor);

        return $roles
            ->filter(function (Role $role) use ($currentRoleIds, $actorPermissionNames): bool {
                if (in_array($role->id, $currentRoleIds, true)) {
                    return true;
                }

                return $role->permissions->pluck('name')->diff($actorPermissionNames)->isEmpty();
            })
            ->values();
    }

    /**
     * Narrows $permissions to the ones a permission picker should offer the
     * acting user: permissions the actor holds, plus the ones in
     * $currentPermissionIds (what the target already has), which are never
     * checked on save and so must stay on the form to be kept.
     *
     * @param User $actor
     * @param Collection<int, Permission> $permissions
     * @param array<int, int> $currentPermissionIds
     *
     * @return Collection<int, Permission>
     */
    public function assignablePermissions(User $actor, Collection $permissions, array $currentPermissionIds = []): Collection
    {
        $actorPermissionNames = $this->permissionNamesHeldBy($actor);

        return $permissions
            ->filter(fn(Permission $permission): bool => in_array($permission->id, $currentPermissionIds, true)
                || in_array($permission->name, $actorPermissionNames, true))
            ->values();
    }

    /**
     * @param User $actor
     * @param array<int, string> $permissionNames
     *
     * @return array<int, string>
     */
    private function namesNotHeldBy(User $actor, array $permissionNames): array
    {
        if ($permissionNames === []) {
            return [];
        }

        return array_values(array_diff($permissionNames, $this->permissionNamesHeldBy($actor)));
    }

    /**
     * @param User $actor
     *
     * @return array<int, string>
     */
    private function permissionNamesHeldBy(User $actor): array
    {
        /** @var array<int, string> $actorPermissionNames */
        $actorPermissionNames = $actor->getAllPermissions()->pluck('name')->all();

        return $actorPermissionNames;
    }
}
