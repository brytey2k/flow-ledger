<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\Department;
use Inertia\Testing\AssertableInertia as Assert;

test('guest is redirected from index', function () {
    $response = $this->get(route('departments.index'));

    $response->assertRedirect(route('login'));
});
test('guest is redirected from create', function () {
    $response = $this->get(route('departments.create'));

    $response->assertRedirect(route('login'));
});
test('guest cannot post to store', function () {
    $response = $this->post(route('departments.store'), ['name' => 'Finance']);

    $response->assertRedirect(route('login'));
});
test('user without access permission cannot view index', function () {
    $this->role->revokePermissionTo(PermissionKey::AccessDepartments->value);

    $response = $this->actingAs($this->user)->get(route('departments.index'));

    $response->assertForbidden();
});
test('user without create permission cannot access create form', function () {
    $this->role->revokePermissionTo(PermissionKey::CreateDepartment->value);

    $response = $this->actingAs($this->user)->get(route('departments.create'));

    $response->assertForbidden();
});
test('authorised user can view index', function () {
    $response = $this->actingAs($this->user)->get(route('departments.index'));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Departments/Index')
        ->has('departments')
        ->where('query', null)
        ->where('can', ['create' => true, 'manage' => true, 'delete' => true]));
});
test('index sends each department by name', function () {
    $later = Department::factory()->create(['name' => 'Zz Index Test']);
    $earlier = Department::factory()->create(['name' => 'Aa Index Test', 'created_at' => '2026-03-01 14:30:00']);

    $departments = collect($this->actingAs($this->user)->get(route('departments.index'))->inertiaProps('departments'))
        ->whereIn('id', [$later->id, $earlier->id])
        ->values();

    expect($departments->pluck('name')->all())->toBe(['Aa Index Test', 'Zz Index Test'])
        ->and($departments[0])->toBe([
            'id' => $earlier->id,
            'name' => 'Aa Index Test',
            'createdAt' => '2026-03-01T14:30:00+00:00',
        ]);
});
test('index filters departments by the search', function () {
    Department::factory()->create(['name' => 'Searchable Unit']);
    Department::factory()->create(['name' => 'Other Unit']);

    $this->actingAs($this->user)
        ->get(route('departments.index', ['q' => 'searchable']))
        ->assertInertia(fn(Assert $page) => $page
            ->where('query', 'searchable')
            ->where('departments', fn($departments) => collect($departments)->pluck('name')->all() === ['Searchable Unit']));
});
test('a user who may not add or delete departments is not offered it', function () {
    $this->role->revokePermissionTo(PermissionKey::CreateDepartment->value);
    $this->role->revokePermissionTo(PermissionKey::DeleteDepartment->value);

    $this->actingAs($this->user)
        ->get(route('departments.index'))
        ->assertInertia(fn(Assert $page) => $page->where('can', ['create' => false, 'manage' => true, 'delete' => false]));
});
test('authorised user can view create form', function () {
    $response = $this->actingAs($this->user)->get(route('departments.create'));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page->component('Tenant/Departments/Create'));
});
test('authorised user can store department', function () {
    $response = $this->actingAs($this->user)->post(route('departments.store'), [
        'name' => 'Finance',
    ]);

    $response->assertRedirect(route('departments.index'));
    $this->assertDatabaseHas('departments', ['name' => 'Finance']);
});
test('store fails validation for missing name', function () {
    $response = $this->actingAs($this->user)->post(route('departments.store'), []);

    $response->assertSessionHasErrors('name');
});
test('authorised user can view edit form', function () {
    $department = Department::factory()->create();

    $response = $this->actingAs($this->user)->get(route('departments.edit', $department));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Departments/Edit')
        ->where('department.id', $department->id)
        ->where('department.name', $department->name)
        ->where('can.delete', true));
});
test('authorised user can update department', function () {
    $department = Department::factory()->create(['name' => 'Old Name']);

    $response = $this->actingAs($this->user)->put(route('departments.update', $department), [
        'name' => 'New Name',
    ]);

    $response->assertRedirect(route('departments.index'));
    $this->assertDatabaseHas('departments', ['id' => $department->id, 'name' => 'New Name']);
});
test('authorised user can delete department', function () {
    $department = Department::factory()->create();

    $response = $this->actingAs($this->user)->delete(route('departments.destroy', $department));

    $response->assertRedirect(route('departments.index'));
    $this->assertSoftDeleted('departments', ['id' => $department->id]);
});
test('a duplicate or missing department name gets the generic messages, not the currency form\'s', function () {
    Department::factory()->create(['name' => 'Taken Name']);

    $this->actingAs($this->user)
        ->post(route('departments.store'), ['name' => 'Taken Name'])
        ->assertSessionHasErrors(['name' => __('validation.unique', ['attribute' => 'name'])]);

    $this->actingAs($this->user)
        ->post(route('departments.store'), [])
        ->assertSessionHasErrors(['name' => __('validation.required', ['attribute' => 'name'])]);
});
