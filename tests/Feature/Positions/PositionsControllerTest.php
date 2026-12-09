<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\Department;
use App\Models\Tenant\Position;
use App\Models\Tenant\Staff;
use Inertia\Testing\AssertableInertia as Assert;

test('guest is redirected from index', function () {
    $response = $this->get(route('positions.index'));

    $response->assertRedirect(route('login'));
});
test('guest is redirected from create', function () {
    $response = $this->get(route('positions.create'));

    $response->assertRedirect(route('login'));
});
test('guest cannot post to store', function () {
    $response = $this->post(route('positions.store'), ['name' => 'Manager']);

    $response->assertRedirect(route('login'));
});
test('user without access permission cannot view index', function () {
    $this->role->revokePermissionTo(PermissionKey::AccessPositions->value);

    $response = $this->actingAs($this->user)->get(route('positions.index'));

    $response->assertForbidden();
});
test('user without create permission cannot access create form', function () {
    $this->role->revokePermissionTo(PermissionKey::CreatePosition->value);

    $response = $this->actingAs($this->user)->get(route('positions.create'));

    $response->assertForbidden();
});
test('authorised user can view index', function () {
    $response = $this->actingAs($this->user)->get(route('positions.index'));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Positions/Index')
        ->has('positions')
        ->where('query', null)
        ->where('can', ['create' => true, 'manage' => true, 'delete' => true]));
});
test('index sends each position by name', function () {
    $later = Position::factory()->create(['name' => 'Zz Index Test']);
    $earlier = Position::factory()->create(['name' => 'Aa Index Test', 'created_at' => '2026-03-01 14:30:00']);

    $positions = collect($this->actingAs($this->user)->get(route('positions.index'))->inertiaProps('positions'))
        ->whereIn('id', [$later->id, $earlier->id])
        ->values();

    expect($positions->pluck('name')->all())->toBe(['Aa Index Test', 'Zz Index Test'])
        ->and($positions[0])->toBe([
            'id' => $earlier->id,
            'name' => 'Aa Index Test',
            'createdAt' => '2026-03-01T14:30:00+00:00',
        ]);
});
test('index filters positions by the search', function () {
    Position::factory()->create(['name' => 'Searchable Unit']);
    Position::factory()->create(['name' => 'Other Unit']);

    $this->actingAs($this->user)
        ->get(route('positions.index', ['q' => 'searchable']))
        ->assertInertia(fn(Assert $page) => $page
            ->where('query', 'searchable')
            ->where('positions', fn($positions) => collect($positions)->pluck('name')->all() === ['Searchable Unit']));
});
test('a user who may not add or delete positions is not offered it', function () {
    $this->role->revokePermissionTo(PermissionKey::CreatePosition->value);
    $this->role->revokePermissionTo(PermissionKey::DeletePosition->value);

    $this->actingAs($this->user)
        ->get(route('positions.index'))
        ->assertInertia(fn(Assert $page) => $page->where('can', ['create' => false, 'manage' => true, 'delete' => false]));
});
test('authorised user can view create form', function () {
    $response = $this->actingAs($this->user)->get(route('positions.create'));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page->component('Tenant/Positions/Create'));
});
test('authorised user can store position', function () {
    $response = $this->actingAs($this->user)->post(route('positions.store'), [
        'name' => 'Manager',
    ]);

    $response->assertRedirect(route('positions.index'));
    $this->assertDatabaseHas('positions', ['name' => 'Manager']);
});
test('store fails validation for missing name', function () {
    $response = $this->actingAs($this->user)->post(route('positions.store'), []);

    $response->assertSessionHasErrors('name');
});
test('authorised user can view edit form', function () {
    $position = Position::factory()->create();

    $response = $this->actingAs($this->user)->get(route('positions.edit', $position));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Positions/Edit')
        ->where('position.id', $position->id)
        ->where('position.name', $position->name)
        ->where('can.delete', true));
});
test('authorised user can update position', function () {
    $position = Position::factory()->create(['name' => 'Old Title']);

    $response = $this->actingAs($this->user)->put(route('positions.update', $position), [
        'name' => 'New Title',
    ]);

    $response->assertRedirect(route('positions.index'));
    $this->assertDatabaseHas('positions', ['id' => $position->id, 'name' => 'New Title']);
});
test('authorised user can delete position', function () {
    $position = Position::factory()->create();

    $response = $this->actingAs($this->user)->delete(route('positions.destroy', $position));

    $response->assertRedirect(route('positions.index'));
    $this->assertSoftDeleted('positions', ['id' => $position->id]);
});
test('delete is blocked when position has staff', function () {
    $position = Position::factory()->create();
    $department = Department::factory()->create();
    Staff::factory()->create(['position_id' => $position->id, 'department_id' => $department->id]);

    $response = $this->actingAs($this->user)->delete(route('positions.destroy', $position));

    $response->assertRedirect();
    $this->assertDatabaseHas('positions', ['id' => $position->id]);
});
