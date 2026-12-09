<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\CostCode;
use App\Models\Tenant\Department;
use Inertia\Testing\AssertableInertia as Assert;

test('guest is redirected from index', function () {
    $this->get(route('cost-codes.index'))->assertRedirect(route('login'));
});
test('guest is redirected from create', function () {
    $this->get(route('cost-codes.create'))->assertRedirect(route('login'));
});
test('guest is redirected from store', function () {
    $this->post(route('cost-codes.store'), [])->assertRedirect(route('login'));
});
test('user without access permission cannot view index', function () {
    $this->role->revokePermissionTo(PermissionKey::AccessCostCodes->value);

    $this->actingAs($this->user)->get(route('cost-codes.index'))->assertForbidden();
});
test('user without access permission cannot view edit', function () {
    $this->role->revokePermissionTo(PermissionKey::AccessCostCodes->value);
    $costCode = CostCode::factory()->create();

    $this->actingAs($this->user)->get(route('cost-codes.edit', $costCode))->assertForbidden();
});
test('user without create permission cannot view create', function () {
    $this->role->revokePermissionTo(PermissionKey::CreateCostCode->value);

    $this->actingAs($this->user)->get(route('cost-codes.create'))->assertForbidden();
});
test('user without create permission cannot store', function () {
    $this->role->revokePermissionTo(PermissionKey::CreateCostCode->value);
    $department = Department::factory()->create();

    $this->actingAs($this->user)->post(route('cost-codes.store'), [
        'name' => 'Test Code',
        'code' => 'TC-0001',
        'department_id' => $department->id,
    ])->assertForbidden();
});
test('user without delete permission cannot destroy', function () {
    $this->role->revokePermissionTo(PermissionKey::DeleteCostCode->value);
    $costCode = CostCode::factory()->create();

    $this->actingAs($this->user)->delete(route('cost-codes.destroy', $costCode))->assertForbidden();
});
test('authorised user can view index', function () {
    $this->actingAs($this->user)->get(route('cost-codes.index'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Tenant/CostCodes/Index')
            ->has('costCodes')
            ->has('departments')
            ->where('query', null)
            ->where('departmentId', null)
            ->where('can', ['create' => true, 'manage' => true, 'delete' => true]));
});
test('index sends each cost code with its department name', function () {
    $department = Department::factory()->create(['name' => 'Index Test Dept']);
    $costCode = CostCode::factory()->create([
        'code' => 'ZZ-IDX-1',
        'name' => 'Index Test Code',
        'department_id' => $department->id,
        'created_at' => '2026-03-01 14:30:00',
    ]);

    $sent = collect($this->actingAs($this->user)->get(route('cost-codes.index'))->inertiaProps('costCodes'))
        ->firstWhere('id', $costCode->id);

    expect($sent)->toBe([
        'id' => $costCode->id,
        'code' => 'ZZ-IDX-1',
        'name' => 'Index Test Code',
        'departmentId' => $department->id,
        'departmentName' => 'Index Test Dept',
        'createdAt' => '2026-03-01T14:30:00+00:00',
    ]);
});
test('index filters by department and keeps that department chosen in the filter', function () {
    $chosen = Department::factory()->create();
    $kept = CostCode::factory()->create(['department_id' => $chosen->id]);
    CostCode::factory()->create();

    $this->actingAs($this->user)
        ->get(route('cost-codes.index', ['department_id' => (string) $chosen->id]))
        ->assertInertia(fn(Assert $page) => $page
            ->where('departmentId', $chosen->id)
            ->where('costCodes', fn($costCodes) => collect($costCodes)->pluck('id')->all() === [$kept->id])
            ->where('departments', fn($departments) => collect($departments)->contains('value', (string) $chosen->id)));
});
test('a user who may not add or delete cost codes is not offered it', function () {
    $this->role->revokePermissionTo(PermissionKey::CreateCostCode->value);
    $this->role->revokePermissionTo(PermissionKey::DeleteCostCode->value);

    $this->actingAs($this->user)
        ->get(route('cost-codes.index'))
        ->assertInertia(fn(Assert $page) => $page->where('can', ['create' => false, 'manage' => true, 'delete' => false]));
});
test('authorised user can view create form with departments', function () {
    $department = Department::factory()->create();

    $response = $this->actingAs($this->user)->get(route('cost-codes.create'));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/CostCodes/Create')
        ->where('departments', fn($departments) => collect($departments)->contains('value', (string) $department->id)));
});
test('authorised user can store valid cost code', function () {
    $department = Department::factory()->create();

    $response = $this->actingAs($this->user)->post(route('cost-codes.store'), [
        'name' => 'Office Supplies',
        'code' => 'OS-1001',
        'department_id' => $department->id,
    ]);

    $response->assertRedirect(route('cost-codes.index'));
    $this->assertDatabaseHas('cost_codes', [
        'name' => 'Office Supplies',
        'code' => 'OS-1001',
        'department_id' => $department->id,
    ]);
});
test('store fails validation when name is missing', function () {
    $department = Department::factory()->create();

    $response = $this->actingAs($this->user)->post(route('cost-codes.store'), [
        'code' => 'OS-1001',
        'department_id' => $department->id,
    ]);

    $response->assertSessionHasErrors('name');
});
test('store fails validation when code is missing', function () {
    $department = Department::factory()->create();

    $response = $this->actingAs($this->user)->post(route('cost-codes.store'), [
        'name' => 'Office Supplies',
        'department_id' => $department->id,
    ]);

    $response->assertSessionHasErrors('code');
});
test('store fails validation when department id is missing', function () {
    $response = $this->actingAs($this->user)->post(route('cost-codes.store'), [
        'name' => 'Office Supplies',
        'code' => 'OS-1001',
    ]);

    $response->assertSessionHasErrors('department_id');
});
test('store fails validation when department id does not exist', function () {
    $response = $this->actingAs($this->user)->post(route('cost-codes.store'), [
        'name' => 'Office Supplies',
        'code' => 'OS-1001',
        'department_id' => 99999,
    ]);

    $response->assertSessionHasErrors('department_id');
});
test('authorised user can view edit form', function () {
    $costCode = CostCode::factory()->create();

    $response = $this->actingAs($this->user)->get(route('cost-codes.edit', $costCode));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/CostCodes/Edit')
        ->where('costCode.id', $costCode->id)
        ->where('costCode.code', $costCode->code)
        ->where('costCode.departmentId', $costCode->department_id)
        ->has('departments')
        ->where('can.delete', true));
});
test('authorised user can update cost code', function () {
    $costCode = CostCode::factory()->create();
    $department = Department::factory()->create();

    $response = $this->actingAs($this->user)->put(route('cost-codes.update', $costCode), [
        'name' => 'Updated Name',
        'code' => 'UP-9999',
        'department_id' => $department->id,
    ]);

    $response->assertRedirect(route('cost-codes.index'));
    $this->assertDatabaseHas('cost_codes', [
        'id' => $costCode->id,
        'name' => 'Updated Name',
        'code' => 'UP-9999',
        'department_id' => $department->id,
    ]);
});
test('authorised user can destroy cost code', function () {
    $costCode = CostCode::factory()->create();

    $response = $this->actingAs($this->user)->delete(route('cost-codes.destroy', $costCode));

    $response->assertRedirect(route('cost-codes.index'));
    $this->assertSoftDeleted('cost_codes', ['id' => $costCode->id]);
});
