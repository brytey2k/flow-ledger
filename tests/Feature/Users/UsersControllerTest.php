<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\PermissionKey;
use App\Enums\Tenant\UserStatus;
use App\Features\DelegateIdentityToIdp;
use App\Jobs\InviteUserToIamJob;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant\User;
use App\Notifications\WelcomeNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Pennant\Feature;

/**
 * The ids of the roles a user form offers.
 *
 * @param Illuminate\Testing\TestResponse $response
 *
 * @return list<int>
 */
function offeredRoleIds(Illuminate\Testing\TestResponse $response): array
{
    return array_map(intval(...), array_column($response->inertiaProps('options.roles'), 'value'));
}

/**
 * The ids of the permissions a permission picker offers, across its groups.
 *
 * @param list<array{permissions: list<array{id: int}>}> $groups
 *
 * @return list<int>
 */
function offeredUserPermissionIds(array $groups): array
{
    return collect($groups)->flatMap(fn(array $group) => array_column($group['permissions'], 'id'))->values()->all();
}

test('guest is redirected from index', function () {
    $this->get(route('users.index'))->assertRedirect(route('login'));
});
test('guest is redirected from create', function () {
    $this->get(route('users.create'))->assertRedirect(route('login'));
});
test('guest is redirected from store', function () {
    $this->post(route('users.store'), [])->assertRedirect(route('login'));
});
test('guest is redirected from permissions edit', function () {
    $user = User::factory()->create();

    $this->get(route('users.permissions.edit', $user))->assertRedirect(route('login'));
});
test('user without access permission cannot view index', function () {
    $this->role->revokePermissionTo(PermissionKey::AccessUsers->value);

    $this->actingAs($this->user)->get(route('users.index'))->assertForbidden();
});
test('user without access permission cannot view edit', function () {
    $this->role->revokePermissionTo(PermissionKey::AccessUsers->value);
    $user = User::factory()->create();

    $this->actingAs($this->user)->get(route('users.edit', $user))->assertForbidden();
});
test('user without manage permissions permission cannot view permissions edit', function () {
    $this->role->revokePermissionTo(PermissionKey::ManageUserPermissions->value);
    $user = User::factory()->create();

    $this->actingAs($this->user)->get(route('users.permissions.edit', $user))->assertForbidden();
});
test('user without manage permissions permission cannot update permissions', function () {
    $this->role->revokePermissionTo(PermissionKey::ManageUserPermissions->value);
    $user = User::factory()->create();
    $permission = Permission::findOrCreate(PermissionKey::AccessCostCodes->value, 'web');

    $this->actingAs($this->user)->put(route('users.permissions.update', $user), [
        'permissions' => [$permission->id],
    ])->assertForbidden();
});
test('access users permission alone does not grant permissions edit', function () {
    $this->role->revokePermissionTo(PermissionKey::ManageUserPermissions->value);
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    $user = User::factory()->create();

    // Holding only the read-level "access users" permission (e.g. a user
    // who can view the user list) must not be enough to reach the
    // permissions-management endpoints.
    $this->actingAs($this->user)->get(route('users.permissions.edit', $user))->assertForbidden();
    $this->actingAs($this->user)->put(route('users.permissions.update', $user), [
        'permissions' => [],
    ])->assertForbidden();
});
test('user without create permission cannot view create', function () {
    $this->role->revokePermissionTo(PermissionKey::CreateUser->value);

    $this->actingAs($this->user)->get(route('users.create'))->assertForbidden();
});
test('user without create permission cannot store', function () {
    $this->role->revokePermissionTo(PermissionKey::CreateUser->value);

    $this->actingAs($this->user)->post(route('users.store'), [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => 'john@example.com',
    ])->assertForbidden();
});
test('user without delete permission cannot destroy', function () {
    $this->role->revokePermissionTo(PermissionKey::DeleteUser->value);
    $user = User::factory()->create();

    $this->actingAs($this->user)->delete(route('users.destroy', $user))->assertForbidden();
});
test('authorised user can view index', function () {
    $this->actingAs($this->user)->get(route('users.index'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Tenant/Users/Index')
            ->has('users')
            ->where('query', null)
            ->where('status', null)
            ->where('roleId', null)
            ->where('identityDelegated', false)
            ->where('requiresTwoStep', false)
            ->where('passwordSignInAllowed', true)
            ->where('statuses', [
                ['value' => 'invited', 'label' => __('users.status_invited')],
                ['value' => 'active', 'label' => __('users.status_active')],
                ['value' => 'suspended', 'label' => __('users.status_suspended')],
            ])
            ->where('can', ['create' => true, 'edit' => true, 'delete' => true, 'managePermissions' => true]));
});
test('index sends each user with their roles, status and two-step state', function () {
    $user = User::factory()->create([
        'first_name' => 'Kofi',
        'last_name' => 'Listed',
        'email' => 'kofi.listed@example.com',
        'status' => UserStatus::Suspended,
        'created_at' => '2026-03-01 14:30:00',
    ]);

    $users = collect($this->actingAs($this->user)->get(route('users.index', ['q' => 'kofi.listed']))->inertiaProps('users'));

    expect($users)->toHaveCount(1)
        ->and($users[0])->toBe([
            'id' => $user->id,
            'firstName' => 'Kofi',
            'lastName' => 'Listed',
            'email' => 'kofi.listed@example.com',
            'status' => 'suspended',
            'roles' => [],
            'hasTwoStep' => false,
            'createdAt' => '2026-03-01T14:30:00+00:00',
        ]);
});
test('index keeps the role filter it was given, as a number', function () {
    $role = Role::create(['name' => 'filter-role-' . Str::uuid(), 'guard_name' => 'web']);
    $member = User::factory()->create();
    $member->assignRole($role);

    $this->actingAs($this->user)
        ->get(route('users.index', ['role_id' => (string) $role->id, 'status' => 'active']))
        ->assertInertia(fn(Assert $page) => $page
            ->where('roleId', $role->id)
            ->where('status', 'active')
            ->where('users', fn($users) => collect($users)->pluck('id')->all() === [$member->id]));
});
test('index formats role names for display', function () {
    $user = User::factory()->create();
    $role = Role::create(['name' => 'finance_operations_manager', 'guard_name' => 'web']);
    $user->assignRole($role);

    $response = $this->actingAs($this->user)->get(route('users.index'));

    $response->assertOk();
    expect(collect($response->inertiaProps('users'))->firstWhere('id', $user->id)['roles'])->toBe(['Finance Operations Manager']);
});
test('user detail formats role names for display', function () {
    $user = User::factory()->create();
    $role = Role::create(['name' => 'finance_operations_manager', 'guard_name' => 'web']);
    $user->assignRole($role);

    $response = $this->actingAs($this->user)->get(route('users.show', $user));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Users/Show')
        ->where('user.id', $user->id)
        ->where('user.roles', ['Finance Operations Manager']));
});
test('user detail sends the branch and the linked staff profile', function () {
    $user = User::factory()->create(['branch_id' => $this->branch->id]);
    $staff = App\Models\Tenant\Staff::factory()->create(['user_id' => $user->id, 'first_name' => 'Abena', 'last_name' => 'Linked']);

    $this->actingAs($this->user)->get(route('users.show', $user))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('branchName', $this->branch->name)
            ->where('staffProfileId', $staff->id)
            ->where('staffProfileName', 'Abena Linked')
            ->where('can.edit', true)
            ->where('can.delete', true));
});
test('user detail without a staff profile says so', function () {
    $user = User::factory()->create();

    $this->actingAs($this->user)->get(route('users.show', $user))
        ->assertInertia(fn(Assert $page) => $page
            ->where('staffProfileId', null)
            ->where('staffProfileName', null));
});
test('authorised user can view create form with roles', function () {
    $response = $this->actingAs($this->user)->get(route('users.create'));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Users/Create')
        ->has('options.roles')
        ->where('options.branches', fn($branches) => collect($branches)->contains(fn($branch) => $branch['value'] === (string) $this->branch->id && $branch['label'] === $this->branch->name)));
});
test('authorised user can store valid user', function () {
    Notification::fake();
    $email = 'newuser-' . Str::uuid() . '@example.com';

    $response = $this->actingAs($this->user)->post(route('users.store'), [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => $email,
        'branch_id' => $this->branch->id,
    ]);

    $response->assertRedirect(route('users.index'));
    $this->assertDatabaseHas('users', [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => $email,
        'status' => UserStatus::Invited->value,
    ]);

    $user = User::query()->where('email', $email)->firstOrFail();
    expect($user->invited_at)->not->toBeNull();
    expect($user->invited_by)->toBe($this->user->id);
    Notification::assertSentTo($user, WelcomeNotification::class);
});
test('store does not accept an admin-supplied password', function () {
    Notification::fake();
    $email = 'newuser-' . Str::uuid() . '@example.com';

    $this->actingAs($this->user)->post(route('users.store'), [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => $email,
        'password' => 'attacker-chosen-password',
        'branch_id' => $this->branch->id,
    ]);

    $user = User::query()->where('email', $email)->firstOrFail();
    expect(Hash::check('attacker-chosen-password', $user->password))->toBeFalse();
});
test('store fails validation for duplicate email', function () {
    $existing = User::factory()->create();

    $response = $this->actingAs($this->user)->post(route('users.store'), [
        'first_name' => 'Jane',
        'last_name' => 'Doe',
        'email' => $existing->email,
    ]);

    $response->assertSessionHasErrors('email');
});
test('authorised user can view edit form', function () {
    $user = User::factory()->create();

    $role = Role::create(['name' => 'edit-held-' . Str::uuid(), 'guard_name' => 'web']);
    $user->assignRole($role);

    $response = $this->actingAs($this->user)->get(route('users.edit', $user));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Users/Edit')
        ->where('user.id', $user->id)
        ->where('user.email', $user->email)
        ->where('roleIds', [$role->id])
        ->has('options.roles'));
});
test('edit view hides manage permissions link without permission', function () {
    $this->role->revokePermissionTo(PermissionKey::ManageUserPermissions->value);
    $user = User::factory()->create();

    $response = $this->actingAs($this->user)->get(route('users.edit', $user));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page->where('can.managePermissions', false));
});
test('edit view shows manage permissions link with permission', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($this->user)->get(route('users.edit', $user));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page->where('can.managePermissions', true));
});
test('authorised user can update user name', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($this->user)->put(route('users.update', $user), [
        'first_name' => 'Updated',
        'last_name' => 'Name',
        'email' => $user->email,
        'branch_id' => $this->branch->id,
    ]);

    $response->assertRedirect(route('users.index'));
    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'first_name' => 'Updated',
        'last_name' => 'Name',
    ]);
});
test('authorised user can destroy user', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($this->user)->delete(route('users.destroy', $user));

    $response->assertRedirect(route('users.index'));
    $this->assertDatabaseMissing('users', ['id' => $user->id, 'deleted_at' => null]);
});
test('authorised user can view permissions edit form', function () {
    $user = User::factory()->create();

    $permission = Permission::findOrCreate(PermissionKey::AccessCostCodes->value, 'web');
    $user->givePermissionTo($permission);

    $response = $this->actingAs($this->user)->get(route('users.permissions.edit', $user));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Users/Permissions')
        ->where('user.id', $user->id)
        ->where('selectedPermissionIds', [$permission->id])
        ->has('permissionGroups'));
});
test('permissions update syncs permissions to user', function () {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate(PermissionKey::AccessCostCodes->value, 'web');

    $response = $this->actingAs($this->user)->put(route('users.permissions.update', $user), [
        'permissions' => [$permission->id],
    ]);

    $response->assertRedirect(route('users.edit', $user));
    expect($user->fresh()->hasPermissionTo($permission->name))->toBeTrue();
});
test('permissions update with empty array removes all permissions', function () {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate(PermissionKey::AccessCostCodes->value, 'web');
    $user->givePermissionTo($permission);

    $response = $this->actingAs($this->user)->put(route('users.permissions.update', $user), [
        'permissions' => [],
    ]);

    $response->assertRedirect(route('users.edit', $user));
    expect($user->fresh()->hasPermissionTo($permission->name))->toBeFalse();
});
test('permissions update logs activity', function () {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate(PermissionKey::AccessCostCodes->value, 'web');

    $this->actingAs($this->user)->put(route('users.permissions.update', $user), [
        'permissions' => [$permission->id],
    ]);

    $this->assertDatabaseHas('activity_log', [
        'subject_type' => 'user',
        'subject_id' => $user->id,
        'event' => 'user.permissions_synced',
    ]);
});
test('store rejects role that grants permission actor lacks', function () {
    $this->role->revokePermissionTo(PermissionKey::AccessSettings->value);
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    $adminRole = Role::create(['name' => 'escalation-role-' . Str::uuid(), 'guard_name' => 'web']);
    $adminRole->givePermissionTo(PermissionKey::AccessSettings->value);

    $email = 'escalate-store-' . Str::uuid() . '@example.com';

    $response = $this->actingAs($this->user)->post(route('users.store'), [
        'first_name' => 'Escalate',
        'last_name' => 'Attempt',
        'email' => $email,
        'branch_id' => $this->branch->id,
        'roles' => [$adminRole->id],
    ]);

    $response->assertRedirect(route('users.create'));
    $response->assertSessionHas('error', __('flash.users.permission_grant_denied', [
        'permissions' => PermissionKey::AccessSettings->value,
    ]));
    $this->assertDatabaseMissing('users', ['email' => $email]);
});
test('update rejects role that grants permission actor lacks', function () {
    $this->role->revokePermissionTo(PermissionKey::AccessSettings->value);
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    $user = User::factory()->create();
    $adminRole = Role::create(['name' => 'escalation-role-' . Str::uuid(), 'guard_name' => 'web']);
    $adminRole->givePermissionTo(PermissionKey::AccessSettings->value);

    $response = $this->actingAs($this->user)->put(route('users.update', $user), [
        'first_name' => $user->first_name,
        'last_name' => $user->last_name,
        'email' => $user->email,
        'roles' => [$adminRole->id],
    ]);

    $response->assertRedirect(route('users.edit', $user));
    $response->assertSessionHas('error', __('flash.users.permission_grant_denied', [
        'permissions' => PermissionKey::AccessSettings->value,
    ]));
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    expect($user->fresh()->hasRole($adminRole))->toBeFalse();
});
test('update allows resubmitting a role the actor could not have granted', function () {
    $user = User::factory()->create();
    $preExistingRole = Role::create(['name' => 'pre-existing-role-' . Str::uuid(), 'guard_name' => 'web']);
    $preExistingRole->givePermissionTo(PermissionKey::AccessSettings->value);
    $user->assignRole($preExistingRole);

    $this->role->revokePermissionTo(PermissionKey::AccessSettings->value);
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    // Resubmitting the target's pre-existing role (as the edit form would,
    // since it pre-checks the target's current roles) must not be blocked
    // even though the actor could never have granted AccessSettings.
    $response = $this->actingAs($this->user)->put(route('users.update', $user), [
        'first_name' => $user->first_name,
        'last_name' => $user->last_name,
        'email' => $user->email,
        'roles' => [$preExistingRole->id],
    ]);

    $response->assertRedirect(route('users.index'));
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    expect($user->fresh()->hasRole($preExistingRole))->toBeTrue();
});
test('update permissions rejects permission actor lacks', function () {
    $this->role->revokePermissionTo(PermissionKey::AccessSettings->value);
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    $user = User::factory()->create();
    $permission = Permission::findOrCreate(PermissionKey::AccessSettings->value, 'web');

    $response = $this->actingAs($this->user)->put(route('users.permissions.update', $user), [
        'permissions' => [$permission->id],
    ]);

    $response->assertRedirect(route('users.permissions.edit', $user));
    $response->assertSessionHas('error', __('flash.users.permission_grant_denied', [
        'permissions' => PermissionKey::AccessSettings->value,
    ]));
    expect($user->fresh()->hasPermissionTo($permission))->toBeFalse();
});
test('update permissions allows resubmitting a permission the actor could not have granted', function () {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate(PermissionKey::AccessSettings->value, 'web');
    $user->givePermissionTo($permission);

    $this->role->revokePermissionTo(PermissionKey::AccessSettings->value);
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    $response = $this->actingAs($this->user)->put(route('users.permissions.update', $user), [
        'permissions' => [$permission->id],
    ]);

    $response->assertRedirect(route('users.edit', $user));
    expect($user->fresh()->hasPermissionTo($permission))->toBeTrue();
});
test('update permissions allows removing a permission the actor could not have granted', function () {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate(PermissionKey::AccessSettings->value, 'web');
    $user->givePermissionTo($permission);

    $this->role->revokePermissionTo(PermissionKey::AccessSettings->value);
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    $response = $this->actingAs($this->user)->put(route('users.permissions.update', $user), []);

    $response->assertRedirect(route('users.edit', $user));
    expect($user->fresh()->hasPermissionTo($permission))->toBeFalse();
});

test('create shows invite view when identity is delegated', function () {
    Feature::for($this->tenant)->activate(DelegateIdentityToIdp::class);

    $response = $this->actingAs($this->user)->get(route('users.create'));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page->component('Tenant/Users/Invite'));
});

test('storeInvite is forbidden when identity is not delegated', function () {
    Feature::for($this->tenant)->deactivate(DelegateIdentityToIdp::class);

    $this->actingAs($this->user)->post(route('users.invite.store'), [
        'first_name' => 'Jane',
        'last_name' => 'Doe',
        'email' => 'invitee-' . Str::uuid() . '@example.com',
        'branch_id' => $this->branch->id,
    ])->assertForbidden();
});

test('authorised user can invite a user when identity is delegated', function () {
    Feature::for($this->tenant)->activate(DelegateIdentityToIdp::class);
    Queue::fake();

    $email = 'invitee-' . Str::uuid() . '@example.com';

    $response = $this->actingAs($this->user)->post(route('users.invite.store'), [
        'first_name' => 'Jane',
        'last_name' => 'Doe',
        'email' => $email,
        'branch_id' => $this->branch->id,
    ]);

    $response->assertRedirect(route('users.index'));
    $this->assertDatabaseHas('users', [
        'email' => $email,
        'status' => UserStatus::Invited->value,
    ]);

    $invitedUser = User::query()->where('email', $email)->firstOrFail();
    Queue::assertPushed(InviteUserToIamJob::class, fn(InviteUserToIamJob $job): bool => $job->userId === $invitedUser->id);
});

test('storeInvite rejects role that grants permission actor lacks', function () {
    Feature::for($this->tenant)->activate(DelegateIdentityToIdp::class);
    $this->role->revokePermissionTo(PermissionKey::AccessSettings->value);
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    $adminRole = Role::create(['name' => 'escalation-invite-role-' . Str::uuid(), 'guard_name' => 'web']);
    $adminRole->givePermissionTo(PermissionKey::AccessSettings->value);

    $email = 'escalate-invite-' . Str::uuid() . '@example.com';

    $response = $this->actingAs($this->user)->post(route('users.invite.store'), [
        'first_name' => 'Escalate',
        'last_name' => 'Attempt',
        'email' => $email,
        'branch_id' => $this->branch->id,
        'roles' => [$adminRole->id],
    ]);

    $response->assertRedirect(route('users.create'));
    $this->assertDatabaseMissing('users', ['email' => $email]);
});

test('resend invite dispatches job for an invited user', function () {
    Feature::for($this->tenant)->activate(DelegateIdentityToIdp::class);
    Queue::fake();

    $user = User::factory()->create([
        'branch_id' => $this->branch->id,
        'status' => UserStatus::Invited,
    ]);

    $response = $this->actingAs($this->user)->post(route('users.invite.resend', $user));

    $response->assertRedirect(route('users.index'));
    Queue::assertPushed(InviteUserToIamJob::class, fn(InviteUserToIamJob $job): bool => $job->userId === $user->id);
});

test('resend invite is forbidden when identity is not delegated', function () {
    Feature::for($this->tenant)->deactivate(DelegateIdentityToIdp::class);

    $user = User::factory()->create(['branch_id' => $this->branch->id, 'status' => UserStatus::Invited]);

    $this->actingAs($this->user)->post(route('users.invite.resend', $user))->assertForbidden();
});

test('resend invite returns not found for a user who already accepted', function () {
    Feature::for($this->tenant)->activate(DelegateIdentityToIdp::class);

    $user = User::factory()->create(['branch_id' => $this->branch->id, 'status' => UserStatus::Active]);

    $this->actingAs($this->user)->post(route('users.invite.resend', $user))->assertNotFound();
});

test('resend welcome sends notification for an invited user', function () {
    Notification::fake();

    $user = User::factory()->create([
        'branch_id' => $this->branch->id,
        'status' => UserStatus::Invited,
    ]);

    $response = $this->actingAs($this->user)->post(route('users.welcome.resend', $user));

    $response->assertRedirect(route('users.index'));
    Notification::assertSentTo($user, WelcomeNotification::class);
});

test('resend welcome is forbidden when identity is delegated', function () {
    Feature::for($this->tenant)->activate(DelegateIdentityToIdp::class);

    $user = User::factory()->create(['branch_id' => $this->branch->id, 'status' => UserStatus::Invited]);

    $this->actingAs($this->user)->post(route('users.welcome.resend', $user))->assertForbidden();
});

test('resend welcome returns not found for a user who already accepted', function () {
    $user = User::factory()->create(['branch_id' => $this->branch->id, 'status' => UserStatus::Active]);

    $this->actingAs($this->user)->post(route('users.welcome.resend', $user))->assertNotFound();
});

test('create only offers roles the actor could grant', function () {
    $this->role->revokePermissionTo(PermissionKey::AccessSettings->value);
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    $grantableRole = Role::create(['name' => 'grantable-' . Str::uuid(), 'guard_name' => 'web']);
    $grantableRole->givePermissionTo(PermissionKey::AccessUsers->value);
    $escalatingRole = Role::create(['name' => 'escalating-' . Str::uuid(), 'guard_name' => 'web']);
    $escalatingRole->givePermissionTo([PermissionKey::AccessUsers->value, PermissionKey::AccessSettings->value]);

    $response = $this->actingAs($this->user)->get(route('users.create'));

    $response->assertOk();
    expect(offeredRoleIds($response))
        ->toContain($grantableRole->id)
        ->not->toContain($escalatingRole->id);
});

test('invite only offers roles the actor could grant', function () {
    Feature::for($this->tenant)->activate(DelegateIdentityToIdp::class);
    $this->role->revokePermissionTo(PermissionKey::AccessSettings->value);
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    $grantableRole = Role::create(['name' => 'grantable-' . Str::uuid(), 'guard_name' => 'web']);
    $grantableRole->givePermissionTo(PermissionKey::AccessUsers->value);
    $escalatingRole = Role::create(['name' => 'escalating-' . Str::uuid(), 'guard_name' => 'web']);
    $escalatingRole->givePermissionTo(PermissionKey::AccessSettings->value);

    $response = $this->actingAs($this->user)->get(route('users.create'));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page->component('Tenant/Users/Invite'));
    expect(offeredRoleIds($response))
        ->toContain($grantableRole->id)
        ->not->toContain($escalatingRole->id);
});

test('create offers every role to an actor holding every permission', function () {
    $escalatingRole = Role::create(['name' => 'escalating-' . Str::uuid(), 'guard_name' => 'web']);
    $escalatingRole->givePermissionTo(PermissionKey::AccessSettings->value);

    $response = $this->actingAs($this->user)->get(route('users.create'));

    $response->assertOk();
    expect(offeredRoleIds($response))->toContain($escalatingRole->id);
});

test('edit hides roles the actor could not grant but keeps the ones the user already holds', function () {
    $heldRole = Role::create(['name' => 'held-' . Str::uuid(), 'guard_name' => 'web']);
    $heldRole->givePermissionTo(PermissionKey::AccessSettings->value);
    $targetUser = User::factory()->create();
    $targetUser->assignRole($heldRole);

    $escalatingRole = Role::create(['name' => 'escalating-' . Str::uuid(), 'guard_name' => 'web']);
    $escalatingRole->givePermissionTo(PermissionKey::AccessSettings->value);

    $this->role->revokePermissionTo(PermissionKey::AccessSettings->value);
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    $response = $this->actingAs($this->user)->get(route('users.edit', $targetUser));

    $response->assertOk();
    expect(offeredRoleIds($response))
        ->toContain($heldRole->id)
        ->not->toContain($escalatingRole->id)
        ->and($response->inertiaProps('roleIds'))->toBe([$heldRole->id]);
});

test('edit offers every role to an actor holding every permission', function () {
    $targetUser = User::factory()->create();
    $escalatingRole = Role::create(['name' => 'escalating-' . Str::uuid(), 'guard_name' => 'web']);
    $escalatingRole->givePermissionTo(PermissionKey::AccessSettings->value);

    $response = $this->actingAs($this->user)->get(route('users.edit', $targetUser));

    $response->assertOk();
    expect(offeredRoleIds($response))->toContain($escalatingRole->id);
});

test('permissions edit hides permissions the actor lacks but keeps the ones the user already holds', function () {
    $heldPermission = Permission::findOrCreate(PermissionKey::AccessCostCodes->value, 'web');
    $lackedPermission = Permission::findOrCreate(PermissionKey::AccessSettings->value, 'web');
    $grantablePermission = Permission::findOrCreate(PermissionKey::AccessUsers->value, 'web');

    $targetUser = User::factory()->create();
    $targetUser->givePermissionTo($heldPermission);

    $this->role->revokePermissionTo([$heldPermission, $lackedPermission]);
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    $response = $this->actingAs($this->user)->get(route('users.permissions.edit', $targetUser));

    $response->assertOk();
    expect(offeredUserPermissionIds($response->inertiaProps('permissionGroups')))
        ->toContain($grantablePermission->id)
        ->toContain($heldPermission->id)
        ->not->toContain($lackedPermission->id)
        ->and($response->inertiaProps('selectedPermissionIds'))->toBe([$heldPermission->id]);
});

test('permissions edit offers every permission to an actor holding every permission', function () {
    $targetUser = User::factory()->create();

    $response = $this->actingAs($this->user)->get(route('users.permissions.edit', $targetUser));

    $response->assertOk();
    expect(offeredUserPermissionIds($response->inertiaProps('permissionGroups')))->toHaveCount(Permission::count());
});
