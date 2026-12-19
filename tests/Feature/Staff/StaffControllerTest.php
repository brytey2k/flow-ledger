<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Department;
use App\Models\Tenant\Position;
use App\Models\Tenant\Staff;
use App\Models\Tenant\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guest is redirected from index', function () {
    $response = $this->get(route('staff.index'));

    $response->assertRedirect(route('login'));
});
test('guest cannot create staff', function () {
    $response = $this->post(route('staff.store'), []);

    $response->assertRedirect(route('login'));
});
test('user without permission cannot access index', function () {
    $this->role->revokePermissionTo(PermissionKey::AccessStaff->value);

    $response = $this->actingAs($this->user)->get(route('staff.index'));

    $response->assertForbidden();
});
test('user without permission cannot create staff', function () {
    $this->role->revokePermissionTo(PermissionKey::CreateStaff->value);

    $response = $this->actingAs($this->user)->post(route('staff.store'), []);

    $response->assertForbidden();
});
test('user without view descendant branches cannot view out of branch staff', function () {
    $this->role->revokePermissionTo(PermissionKey::ViewDescendantBranches->value);
    $otherBranch = Branch::factory()->create(['level_id' => $this->level->id]);
    $staff = Staff::factory()->withBranch($otherBranch)->create();

    $response = $this->actingAs($this->user)->get(route('staff.show', $staff));

    $response->assertForbidden();
});
test('user without view descendant branches cannot edit out of branch staff', function () {
    $this->role->revokePermissionTo(PermissionKey::ViewDescendantBranches->value);
    $otherBranch = Branch::factory()->create(['level_id' => $this->level->id]);
    $staff = Staff::factory()->withBranch($otherBranch)->create();

    $response = $this->actingAs($this->user)->get(route('staff.edit', $staff));

    $response->assertForbidden();
});
test('user without view descendant branches cannot update out of branch staff', function () {
    $this->role->revokePermissionTo(PermissionKey::ViewDescendantBranches->value);
    $otherBranch = Branch::factory()->create(['level_id' => $this->level->id]);
    $staff = Staff::factory()->withBranch($otherBranch)->create();

    $response = $this->actingAs($this->user)->put(route('staff.update', $staff), [
        'first_name' => 'Hacked',
        'last_name' => $staff->last_name,
        'department_id' => $staff->department_id,
        'position_id' => $staff->position_id,
    ]);

    $response->assertForbidden();
    $this->assertDatabaseMissing('staff', ['id' => $staff->id, 'first_name' => 'Hacked']);
});
test('user without view descendant branches cannot delete out of branch staff', function () {
    $this->role->revokePermissionTo(PermissionKey::ViewDescendantBranches->value);
    $otherBranch = Branch::factory()->create(['level_id' => $this->level->id]);
    $staff = Staff::factory()->withBranch($otherBranch)->create();

    $response = $this->actingAs($this->user)->delete(route('staff.destroy', $staff));

    $response->assertForbidden();
    $this->assertDatabaseHas('staff', ['id' => $staff->id, 'deleted_at' => null]);
});
test('user can view staff in their own branch', function () {
    $this->role->revokePermissionTo(PermissionKey::ViewDescendantBranches->value);
    $staff = Staff::factory()->withBranch($this->branch)->create();

    $response = $this->actingAs($this->user)->get(route('staff.show', $staff));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Staff/Show')
        ->where('staff.id', $staff->id));
});
test('cannot create user with existing email on staff create', function () {
    $existingUser = User::factory()->create();
    $staff = Staff::factory()->make();

    $response = $this->actingAs($this->user)->post(route('staff.store'), [
        'first_name' => $staff->first_name,
        'last_name' => $staff->last_name,
        'email' => $staff->email,
        'department_id' => $staff->department_id,
        'position_id' => $staff->position_id,
        'user_action' => 'create',
        'user_email' => $existingUser->email,
    ]);

    $response->assertSessionHasErrors('user_email');
});
test('cannot link already linked user to another staff on update', function () {
    $linkedUser = User::factory()->create();
    Staff::factory()->withUser($linkedUser)->create();

    $otherStaff = Staff::factory()->create();

    $response = $this->actingAs($this->user)->put(route('staff.update', $otherStaff), [
        'first_name' => $otherStaff->first_name,
        'last_name' => $otherStaff->last_name,
        'department_id' => $otherStaff->department_id,
        'position_id' => $otherStaff->position_id,
        'user_action' => 'link',
        'user_id' => $linkedUser->id,
    ]);

    $response->assertSessionHasErrors('user_id');
});
test('updating staff with existing linked user does not change the link', function () {
    $linkedUser = User::factory()->create();
    $staff = Staff::factory()->withUser($linkedUser)->create();

    $differentUser = User::factory()->create();

    $this->actingAs($this->user)->put(route('staff.update', $staff), [
        'first_name' => $staff->first_name,
        'last_name' => $staff->last_name,
        'department_id' => $staff->department_id,
        'position_id' => $staff->position_id,
        'user_action' => 'link',
        'user_id' => $differentUser->id,
    ]);

    $this->assertDatabaseHas('staff', ['id' => $staff->id, 'user_id' => $linkedUser->id]);
});
test('authorized user can view staff index', function () {
    $response = $this->actingAs($this->user)->get(route('staff.index'));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Staff/Index')
        ->has('staff')
        ->has('departments')
        ->has('positions')
        ->where('filters', ['query' => null, 'departmentId' => null, 'positionId' => null, 'branchId' => null])
        ->where('branches', [['value' => (string) $this->branch->id, 'label' => $this->branch->name]])
        ->where('can', ['create' => true, 'manage' => true, 'delete' => true]));
});
test('index sends each staff member as a row', function () {
    $department = Department::factory()->create(['name' => 'Row Department']);
    $position = Position::factory()->create(['name' => 'Row Position']);
    $staff = Staff::factory()->withBranch($this->branch)->create([
        'first_name' => 'Rowan',
        'last_name' => 'Atkins',
        'email' => 'rowan@example.com',
        'phone' => '+233246227810',
        'department_id' => $department->id,
        'position_id' => $position->id,
        'created_at' => '2026-03-01 14:30:00',
    ]);

    $row = collect($this->actingAs($this->user)->get(route('staff.index'))->inertiaProps('staff'))->firstWhere('id', $staff->id);

    expect($row)->toBe([
        'id' => $staff->id,
        'fullName' => 'Rowan Atkins',
        'departmentName' => 'Row Department',
        'positionName' => 'Row Position',
        'email' => 'rowan@example.com',
        'phone' => '+233246227810',
        'createdAt' => '2026-03-01T14:30:00+00:00',
        'managedByEaziHr' => false,
        'employmentStatus' => 'active',
    ]);
});
test('index lists staff who are in no branch', function () {
    $staff = Staff::factory()->create(['branch_id' => null]);

    $ids = collect($this->actingAs($this->user)->get(route('staff.index'))->inertiaProps('staff'))->pluck('id');

    expect($ids)->toContain($staff->id);
});
test('index keeps the chosen filters as numbers so the selects show them', function () {
    $department = Department::factory()->create();
    $kept = Staff::factory()->withBranch($this->branch)->create(['department_id' => $department->id]);
    Staff::factory()->withBranch($this->branch)->create();

    $this->actingAs($this->user)
        ->get(route('staff.index', ['department_id' => (string) $department->id, 'branch_id' => (string) $this->branch->id, 'position_id' => '']))
        ->assertInertia(fn(Assert $page) => $page
            ->where('filters.departmentId', $department->id)
            ->where('filters.branchId', $this->branch->id)
            ->where('filters.positionId', null)
            ->where('staff', fn($staff) => collect($staff)->pluck('id')->all() === [$kept->id]));
});
test('a user who may only view staff is not offered adding or deleting', function () {
    $this->role->revokePermissionTo([PermissionKey::CreateStaff->value, PermissionKey::DeleteStaff->value]);
    $staff = Staff::factory()->withBranch($this->branch)->create();

    $this->actingAs($this->user)
        ->get(route('staff.index'))
        ->assertInertia(fn(Assert $page) => $page->where('can', ['create' => false, 'manage' => true, 'delete' => false]));
    $this->actingAs($this->user)
        ->get(route('staff.show', $staff))
        ->assertInertia(fn(Assert $page) => $page->where('can.delete', false));
});
test('authorized user can view create form', function () {
    $response = $this->actingAs($this->user)->get(route('staff.create'));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Staff/Create')
        ->has('options.departments')
        ->has('options.positions')
        ->has('options.roles')
        ->has('options.unlinkedUsers'));
});
test('the staff form only offers branches the user may place staff in', function () {
    $this->role->revokePermissionTo(PermissionKey::ViewDescendantBranches->value);
    Branch::factory()->create(['level_id' => $this->level->id]);

    $this->actingAs($this->user)
        ->get(route('staff.create'))
        ->assertInertia(fn(Assert $page) => $page
            ->where('options.branches', [['value' => (string) $this->branch->id, 'label' => $this->branch->name]]));
});
test('the staff form labels unlinked users with their name and email', function () {
    $unlinked = User::factory()->create();

    $options = collect($this->actingAs($this->user)->get(route('staff.create'))->inertiaProps('options.unlinkedUsers'));

    expect($options->firstWhere('value', (string) $unlinked->id))->toBe([
        'value' => (string) $unlinked->id,
        'label' => "{$unlinked->name} — {$unlinked->email}",
    ]);
});
test('can create staff without user', function () {
    $department = Department::factory()->create();
    $position = Position::factory()->create();

    $response = $this->actingAs($this->user)->post(route('staff.store'), [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'department_id' => $department->id,
        'position_id' => $position->id,
    ]);

    $response->assertRedirect(route('staff.index'));
    $this->assertDatabaseHas('staff', [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'department_id' => $department->id,
        'position_id' => $position->id,
    ]);
});
test('can update staff', function () {
    $staff = Staff::factory()->create();

    $response = $this->actingAs($this->user)->put(route('staff.update', $staff), [
        'first_name' => 'UpdatedFirst',
        'last_name' => $staff->last_name,
        'department_id' => $staff->department_id,
        'position_id' => $staff->position_id,
    ]);

    $response->assertRedirect(route('staff.index'));
    $this->assertDatabaseHas('staff', [
        'id' => $staff->id,
        'first_name' => 'UpdatedFirst',
    ]);
});
test('store assembles phone country and phone number', function () {
    $department = Department::factory()->create();
    $position = Position::factory()->create();

    $this->actingAs($this->user)->post(route('staff.store'), [
        'first_name' => 'Phone',
        'last_name' => 'Create',
        'department_id' => $department->id,
        'position_id' => $position->id,
        'phone_country' => 'GH',
        'phone_number' => '0246227810',
    ]);

    $this->assertDatabaseHas('staff', [
        'first_name' => 'Phone',
        'last_name' => 'Create',
        'phone' => '+233246227810',
    ]);
});
test('update assembles phone country and phone number', function () {
    $staff = Staff::factory()->create(['phone' => null]);

    $this->actingAs($this->user)->put(route('staff.update', $staff), [
        'first_name' => $staff->first_name,
        'last_name' => $staff->last_name,
        'department_id' => $staff->department_id,
        'position_id' => $staff->position_id,
        'phone_country' => 'NG',
        'phone_number' => '08031234567',
    ]);

    $this->assertDatabaseHas('staff', [
        'id' => $staff->id,
        'phone' => '+2348031234567',
    ]);
});
test('can delete staff', function () {
    $staff = Staff::factory()->create();

    $response = $this->actingAs($this->user)->delete(route('staff.destroy', $staff));

    $response->assertRedirect(route('staff.index'));
    $this->assertDatabaseMissing('staff', ['id' => $staff->id, 'deleted_at' => null]);
});
test('authorized user can view edit form', function () {
    $staff = Staff::factory()->withBranch($this->branch)->create([
        'first_name' => 'Edna',
        'last_name' => 'Mensah',
        'email' => 'edna@example.com',
        'phone' => '+2348012345678',
        'user_id' => null,
    ]);

    $response = $this->actingAs($this->user)->get(route('staff.edit', $staff));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Staff/Edit')
        ->where('staff.id', $staff->id)
        ->where('staff.firstName', 'Edna')
        ->where('staff.lastName', 'Mensah')
        ->where('staff.email', 'edna@example.com')
        ->where('staff.phoneCountry', 'NG')
        ->where('staff.phoneNumber', '8012345678')
        ->where('staff.departmentId', $staff->department_id)
        ->where('staff.positionId', $staff->position_id)
        ->where('staff.branchId', $this->branch->id)
        ->where('staff.user', null)
        ->where('can.delete', true));
});
test('show sends the staff member with their branch and linked account', function () {
    $linkedUser = User::factory()->create();
    $staff = Staff::factory()->withBranch($this->branch)->withUser($linkedUser)->create(['phone' => '+233246227810']);

    $this->actingAs($this->user)
        ->get(route('staff.show', $staff))
        ->assertInertia(fn(Assert $page) => $page
            ->component('Tenant/Staff/Show')
            ->where('staff.fullName', $staff->full_name)
            ->where('staff.phone', '+233246227810')
            ->where('staff.departmentName', $staff->department->name)
            ->where('staff.branchName', $this->branch->name)
            ->where('staff.user', ['id' => $linkedUser->id, 'name' => $linkedUser->name, 'email' => $linkedUser->email])
            ->where('can', ['create' => true, 'manage' => true, 'delete' => true]));
});
test('user without permission cannot delete staff', function () {
    $this->role->revokePermissionTo(PermissionKey::DeleteStaff->value);
    $staff = Staff::factory()->create();

    $response = $this->actingAs($this->user)->delete(route('staff.destroy', $staff));

    $response->assertForbidden();
});
test('can create staff with link user action', function () {
    $department = Department::factory()->create();
    $position = Position::factory()->create();
    $unlinkedUser = User::factory()->create();

    $response = $this->actingAs($this->user)->post(route('staff.store'), [
        'first_name' => 'Jane',
        'last_name' => 'Smith',
        'department_id' => $department->id,
        'position_id' => $position->id,
        'user_action' => 'link',
        'user_id' => $unlinkedUser->id,
    ]);

    $response->assertRedirect(route('staff.index'));
    $this->assertDatabaseHas('staff', [
        'first_name' => 'Jane',
        'last_name' => 'Smith',
        'user_id' => $unlinkedUser->id,
    ]);
});
test('can update staff with link user action', function () {
    $staff = Staff::factory()->create(['user_id' => null]);
    $unlinkedUser = User::factory()->create();

    $response = $this->actingAs($this->user)->put(route('staff.update', $staff), [
        'first_name' => $staff->first_name,
        'last_name' => $staff->last_name,
        'department_id' => $staff->department_id,
        'position_id' => $staff->position_id,
        'user_action' => 'link',
        'user_id' => $unlinkedUser->id,
    ]);

    $response->assertRedirect(route('staff.index'));
    $this->assertDatabaseHas('staff', [
        'id' => $staff->id,
        'user_id' => $unlinkedUser->id,
    ]);
});
test('edit form for staff without user includes unlinked users', function () {
    $staff = Staff::factory()->create(['user_id' => null]);

    $response = $this->actingAs($this->user)->get(route('staff.edit', $staff));

    $response->assertOk();
    expect($response->inertiaProps('options.unlinkedUsers'))->not->toBeEmpty();
});
test('edit form for staff with linked user has empty unlinked users', function () {
    $linkedUser = User::factory()->create();
    $staff = Staff::factory()->withUser($linkedUser)->create();

    $response = $this->actingAs($this->user)->get(route('staff.edit', $staff));

    $response->assertOk();
    expect($response->inertiaProps('options.unlinkedUsers'))->toHaveCount(0)
        ->and($response->inertiaProps('staff.user.id'))->toBe($linkedUser->id);
});
test('can create staff with create user action', function () {
    $department = Department::factory()->create();
    $position = Position::factory()->create();

    $response = $this->actingAs($this->user)->post(route('staff.store'), [
        'first_name' => 'Alice',
        'last_name' => 'Wonderland',
        'department_id' => $department->id,
        'position_id' => $position->id,
        'user_action' => 'create',
        'user_email' => 'alice@example.com',
    ]);

    $response->assertRedirect(route('staff.index'));
    $this->assertDatabaseHas('staff', ['first_name' => 'Alice', 'last_name' => 'Wonderland']);
    $this->assertDatabaseHas('users', ['email' => 'alice@example.com']);
});
test('store fails validation when user action is create but email missing', function () {
    $department = Department::factory()->create();
    $position = Position::factory()->create();

    $response = $this->actingAs($this->user)->post(route('staff.store'), [
        'first_name' => 'Bob',
        'last_name' => 'Builder',
        'department_id' => $department->id,
        'position_id' => $position->id,
        'user_action' => 'create',
    ]);

    $response->assertSessionHasErrors('user_email');
});
test('update with create user action links new user to staff', function () {
    $staff = Staff::factory()->create(['user_id' => null]);

    $response = $this->actingAs($this->user)->put(route('staff.update', $staff), [
        'first_name' => $staff->first_name,
        'last_name' => $staff->last_name,
        'department_id' => $staff->department_id,
        'position_id' => $staff->position_id,
        'user_action' => 'create',
        'user_email' => 'newuser@example.com',
    ]);

    $response->assertRedirect(route('staff.index'));
    $this->assertDatabaseHas('users', ['email' => 'newuser@example.com']);
    $staff->refresh();
    expect($staff->user_id)->not->toBeNull();
});
test('update fails validation when user action is create but email missing', function () {
    $staff = Staff::factory()->create(['user_id' => null]);

    $response = $this->actingAs($this->user)->put(route('staff.update', $staff), [
        'first_name' => $staff->first_name,
        'last_name' => $staff->last_name,
        'department_id' => $staff->department_id,
        'position_id' => $staff->position_id,
        'user_action' => 'create',
    ]);

    $response->assertSessionHasErrors('user_email');
});

test('store and update refuse an incomplete phone number', function () {
    $staff = Staff::factory()->create(['phone' => '+233246227810']);
    $data = [
        'first_name' => 'Ama',
        'last_name' => 'Mensah',
        'phone_country' => 'GH',
        'phone_number' => '24622',
        'department_id' => $staff->department_id,
        'position_id' => $staff->position_id,
    ];

    $this->actingAs($this->user)->post(route('staff.store'), $data)->assertSessionHasErrors('phone');
    $this->actingAs($this->user)->put(route('staff.update', $staff), $data)->assertSessionHasErrors('phone');

    expect($staff->fresh()->phone)->toBe('+233246227810');
});
