<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Enums\Tenant\UserStatus;
use App\Features\DelegateIdentityToIdp;
use App\Features\LocalAuth;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\PermissionGroupData;
use App\Http\Inertia\Data\Tenant\UserAbilities;
use App\Http\Inertia\Data\Tenant\UserCreateProps;
use App\Http\Inertia\Data\Tenant\UserData;
use App\Http\Inertia\Data\Tenant\UserEditProps;
use App\Http\Inertia\Data\Tenant\UserFormOptions;
use App\Http\Inertia\Data\Tenant\UserPermissionsProps;
use App\Http\Inertia\Data\Tenant\UserShowProps;
use App\Http\Inertia\Data\Tenant\UsersIndexProps;
use App\Http\Requests\IndexFilterRequest;
use App\Http\Requests\Tenant\PermissionsSyncRequest;
use App\Http\Requests\Tenant\UserInviteRequest;
use App\Http\Requests\Tenant\UserStoreRequest;
use App\Http\Requests\Tenant\UserUpdateRequest;
use App\Jobs\InviteUserToIamJob;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Tenant\Branch;
use App\Models\Tenant\User;
use App\Notifications\WelcomeNotification;
use App\Repositories\BranchRepository;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;
use App\Services\PermissionEscalationGuard;
use App\Services\SettingsService;
use App\Services\UserService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Pennant\Feature;

class UsersController extends Controller
{
    public function __construct(
        private readonly UserService $service,
        private readonly UserRepository $repository,
        private readonly RoleRepository $roleRepository,
        private readonly PermissionRepository $permissionRepository,
        private readonly BranchRepository $branchRepository,
        private readonly PermissionEscalationGuard $permissionEscalationGuard,
        private readonly SettingsService $settingsService,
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

        return __('flash.users.permission_grant_denied', ['permissions' => $permissionsText]);
    }

    private function identityDelegated(): bool
    {
        return Feature::for(tenant())->active(DelegateIdentityToIdp::class);
    }

    private function currentIdpTenantId(): string|null
    {
        /** @var Tenant|null $currentTenant */
        $currentTenant = tenant();

        return $currentTenant?->idp_tenant_id;
    }

    public function index(IndexFilterRequest $request, #[CurrentUser] User $actor): Response
    {
        $filters = $request->filters();
        $users = $this->repository->allWithRoles($filters);
        $roles = $this->roleRepository->allOrderedByName();

        return Inertia::render('Tenant/Users/Index', new UsersIndexProps(
            users: array_values($users->map(UserData::fromModel(...))->all()),
            statuses: array_map(fn(UserStatus $status): OptionData => new OptionData($status->value, $status->label()), UserStatus::cases()),
            roles: array_values($roles->map(fn(Role $role): OptionData => new OptionData((string) $role->id, Str::headline($role->name)))->all()),
            query: $filters['q'] ?? null,
            status: $filters['status'] ?? null,
            roleId: isset($filters['role_id']) ? (int) $filters['role_id'] : null,
            identityDelegated: $this->identityDelegated(),
            requiresTwoStep: $this->settingsService->requiresTwoStep(),
            passwordSignInAllowed: Feature::for(tenant())->active(LocalAuth::class),
            can: UserAbilities::for($actor),
        ));
    }

    /**
     * The form for adding a user, or for inviting one where the IdP holds the users' identities.
     *
     * @param User $actor
     */
    public function create(#[CurrentUser] User $actor): Response
    {
        $roles = $this->permissionEscalationGuard->assignableRoles($actor, $this->roleRepository->allOrderedByName());
        $branches = $this->branchRepository->allOrderedByName();

        return Inertia::render(
            $this->identityDelegated() ? 'Tenant/Users/Invite' : 'Tenant/Users/Create',
            new UserCreateProps(options: UserFormOptions::of($branches, $roles)),
        );
    }

    public function store(UserStoreRequest $request): RedirectResponse
    {
        $dto = $request->toDto();

        /** @var User $actor */
        $actor = $request->user();

        // A brand-new account has no existing roles, so every requested role is
        // "newly granted" — this is what stops a CreateUser-only attacker from
        // spinning up an account pre-assigned to an admin role they couldn't
        // otherwise reach.
        $deniedPermissionNames = $this->permissionEscalationGuard->deniedPermissionNamesForRoles($actor, $dto->roles, []);
        if ($deniedPermissionNames !== []) {
            return redirect()
                ->route('users.create')
                ->withInput($request->all())
                ->with('error', $this->permissionGrantDeniedMessage($deniedPermissionNames));
        }

        $this->service->create($dto, $actor);

        return redirect()
            ->route('users.index')
            ->with('success', __('flash.users.created'));
    }

    /**
     * Invite a new user when identity is delegated to the IDP.
     *
     * @param UserInviteRequest $request
     */
    public function storeInvite(UserInviteRequest $request): RedirectResponse
    {
        abort_unless($this->identityDelegated(), 403);

        /** @var User $authUser */
        $authUser = $request->user();

        $validated = $request->validated();

        $roleIds = [];
        if (isset($validated['roles']) && is_array($validated['roles'])) {
            /** @var array<int, int|string> $roles */
            $roles = $validated['roles'];
            $roleIds = array_map('intval', $roles);

            $deniedPermissionNames = $this->permissionEscalationGuard->deniedPermissionNamesForRoles($authUser, $roleIds, []);
            if ($deniedPermissionNames !== []) {
                return redirect()
                    ->route('users.create')
                    ->withInput($request->all())
                    ->with('error', $this->permissionGrantDeniedMessage($deniedPermissionNames));
            }
        }

        $user = User::create([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'password' => bcrypt(Str::random(32)),
            'is_oidc_user' => true,
            'status' => UserStatus::Invited,
            'invited_at' => now(),
            'invited_by' => $authUser->id,
            'branch_id' => $validated['branch_id'],
            'operational_branch_id' => $validated['operational_branch_id'] ?? $validated['branch_id'],
        ]);

        if ($roleIds !== []) {
            $user->syncRoles($roleIds);
        }

        InviteUserToIamJob::dispatch($user->id, $this->currentIdpTenantId());

        return redirect()
            ->route('users.index')
            ->with('success', __('flash.users.invited'));
    }

    /**
     * Resend an invitation to a user who has not yet accepted it.
     *
     * @param User $user
     */
    public function resendInvite(User $user): RedirectResponse
    {
        abort_unless($this->identityDelegated(), 403);
        abort_unless($user->status === UserStatus::Invited, 404);

        InviteUserToIamJob::dispatch($user->id, $this->currentIdpTenantId());

        return redirect()
            ->route('users.index')
            ->with('success', __('flash.users.invite_resent'));
    }

    /**
     * Resend the onboarding "set password" email to a locally-created user
     * who has not yet accepted it.
     *
     * @param User $user
     */
    public function resendWelcome(User $user): RedirectResponse
    {
        abort_if($this->identityDelegated(), 403);
        abort_unless($user->status === UserStatus::Invited, 404);

        $token = Password::broker()->createToken($user);
        $user->notify(new WelcomeNotification($token));

        return redirect()
            ->route('users.index')
            ->with('success', __('flash.users.invite_resent'));
    }

    public function edit(User $user, #[CurrentUser] User $actor): Response
    {
        $user->load('roles');
        /** @var list<int> $currentRoleIds */
        $currentRoleIds = array_values(array_map(intval(...), $user->roles->modelKeys()));
        $roles = $this->permissionEscalationGuard->assignableRoles($actor, $this->roleRepository->allOrderedByName(), $currentRoleIds);
        $branches = $this->branchRepository->allOrderedByName();

        return Inertia::render('Tenant/Users/Edit', new UserEditProps(
            user: UserData::fromModel($user),
            roleIds: $currentRoleIds,
            options: UserFormOptions::of($branches, $roles),
            can: UserAbilities::for($actor),
        ));
    }

    public function show(User $user, #[CurrentUser] User $actor): Response
    {
        $user->load(['roles', 'branch', 'staffProfile']);
        $staffProfile = $user->staffProfile;
        /** @var Branch|null $branch the branch may since have been deleted */
        $branch = $user->branch;

        return Inertia::render('Tenant/Users/Show', new UserShowProps(
            user: UserData::fromModel($user),
            branchName: $branch?->name,
            staffProfileId: $staffProfile?->id,
            staffProfileName: $staffProfile !== null ? "{$staffProfile->first_name} {$staffProfile->last_name}" : null,
            can: UserAbilities::for($actor),
        ));
    }

    public function update(UserUpdateRequest $request, User $user): RedirectResponse
    {
        $dto = $request->toDto();

        /** @var User $actor */
        $actor = $request->user();

        /** @var array<int, int> $currentRoleIds */
        $currentRoleIds = $user->roles()->pluck('roles.id')->map(function ($id) {
            /** @var int|string $rawId */
            $rawId = $id;

            return intval($rawId);
        })->all();

        $deniedPermissionNames = $this->permissionEscalationGuard->deniedPermissionNamesForRoles($actor, $dto->roles, $currentRoleIds);
        if ($deniedPermissionNames !== []) {
            return redirect()
                ->route('users.edit', $user)
                ->withInput($request->all())
                ->with('error', $this->permissionGrantDeniedMessage($deniedPermissionNames));
        }

        $this->service->update($user, $dto, $actor);

        return redirect()
            ->route('users.index')
            ->with('success', __('flash.users.updated'));
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->service->delete($user, auth()->user());

        return redirect()
            ->route('users.index')
            ->with('success', __('flash.users.deleted'));
    }

    public function editPermissions(User $user, #[CurrentUser] User $actor): Response
    {
        $user->load(['permissions', 'roles']);
        /** @var list<int> $currentPermissionIds */
        $currentPermissionIds = array_values(array_map(intval(...), $user->permissions->modelKeys()));
        $permissions = $this->permissionEscalationGuard->assignablePermissions($actor, $this->permissionRepository->allOrderedByName(), $currentPermissionIds);

        return Inertia::render('Tenant/Users/Permissions', new UserPermissionsProps(
            user: UserData::fromModel($user),
            permissionGroups: PermissionGroupData::groupsOf($permissions),
            selectedPermissionIds: $currentPermissionIds,
        ));
    }

    public function updatePermissions(PermissionsSyncRequest $request, User $user): RedirectResponse
    {
        $dto = $request->toDto();

        /** @var User $actor */
        $actor = $request->user();

        /** @var array<int, int> $currentPermissionIds */
        $currentPermissionIds = $user->permissions()->pluck('permissions.id')->map(function ($id) {
            /** @var int|string $rawId */
            $rawId = $id;

            return intval($rawId);
        })->all();

        $deniedPermissionNames = $this->permissionEscalationGuard->deniedPermissionNames($actor, $dto->permissionIds, $currentPermissionIds);
        if ($deniedPermissionNames !== []) {
            return redirect()
                ->route('users.permissions.edit', $user)
                ->with('error', $this->permissionGrantDeniedMessage($deniedPermissionNames));
        }

        DB::transaction(function () use ($user, $dto): void {
            if (! empty($dto->permissionIds)) {
                $permissions = $this->permissionRepository->findByIds(array_values($dto->permissionIds));
                $user->syncPermissions($permissions);
            } else {
                $user->syncPermissions([]);
            }
        });

        activity()
            ->performedOn($user)
            ->causedBy($request->user())
            ->event('user.permissions_synced')
            ->withProperties(['permissions' => $user->permissions()->pluck('name')->all()])
            ->log('User permissions updated');

        return redirect()
            ->route('users.edit', $user)
            ->with('success', __('flash.users.permissions_updated'));
    }
}
