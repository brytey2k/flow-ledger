<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Level;
use Inertia\Testing\AssertableInertia as Assert;

test('guest is redirected from index', function () {
    $response = $this->get(route('levels.index'));

    $response->assertRedirect(route('login'));
});
test('guest is redirected from create', function () {
    $response = $this->get(route('levels.create'));

    $response->assertRedirect(route('login'));
});
test('guest cannot post to store', function () {
    $response = $this->post(route('levels.store'), ['name' => 'Head Office', 'position' => 1]);

    $response->assertRedirect(route('login'));
});
test('user without access permission cannot view index', function () {
    $this->role->revokePermissionTo(PermissionKey::AccessLevels->value);

    $response = $this->actingAs($this->user)->get(route('levels.index'));

    $response->assertForbidden();
});
test('user without create permission cannot access create form', function () {
    $this->role->revokePermissionTo(PermissionKey::CreateLevel->value);

    $response = $this->actingAs($this->user)->get(route('levels.create'));

    $response->assertForbidden();
});
test('authorised user can view index', function () {
    $response = $this->actingAs($this->user)->get(route('levels.index'));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Levels/Index')
        ->has('levels')
        ->where('query', null)
        ->where('can', ['create' => true, 'manage' => true]));
});
test('index sends each level with its branch count, ordered by position', function () {
    $lower = Level::factory()->create(['name' => 'Lower Test', 'position' => 902]);
    $upper = Level::factory()->create(['name' => 'Upper Test', 'position' => 901, 'created_at' => '2026-03-01 14:30:00']);
    Branch::factory()->count(2)->create(['level_id' => $upper->id]);

    $levels = collect($this->actingAs($this->user)->get(route('levels.index'))->inertiaProps('levels'))
        ->whereIn('id', [$lower->id, $upper->id])
        ->values();

    expect($levels->pluck('name')->all())->toBe(['Upper Test', 'Lower Test'])
        ->and($levels[0])->toBe([
            'id' => $upper->id,
            'name' => 'Upper Test',
            'position' => 901,
            'branchesCount' => 2,
            'createdAt' => '2026-03-01T14:30:00+00:00',
        ])
        ->and($levels[1]['branchesCount'])->toBe(0);
});
test('index filters levels by the search', function () {
    Level::factory()->create(['name' => 'Searchable Zone']);
    Level::factory()->create(['name' => 'Other Place']);

    $this->actingAs($this->user)
        ->get(route('levels.index', ['q' => 'searchable']))
        ->assertInertia(fn(Assert $page) => $page
            ->where('query', 'searchable')
            ->where('levels', fn($levels) => collect($levels)->pluck('name')->all() === ['Searchable Zone']));
});
test('a user who may not add levels is not offered it', function () {
    $this->role->revokePermissionTo(PermissionKey::CreateLevel->value);

    $this->actingAs($this->user)
        ->get(route('levels.index'))
        ->assertInertia(fn(Assert $page) => $page->where('can', ['create' => false, 'manage' => true]));
});
test('authorised user can view create form', function () {
    Level::factory()->create(['position' => 950]);

    $response = $this->actingAs($this->user)->get(route('levels.create'));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Levels/Create')
        ->where('nextPosition', 951));
});
test('authorised user can store level', function () {
    $response = $this->actingAs($this->user)->post(route('levels.store'), [
        'name' => 'Regional Office',
        'position' => 2,
    ]);

    $response->assertRedirect(route('levels.index'));
    $this->assertDatabaseHas('levels', ['name' => 'Regional Office', 'position' => 2]);
});
test('store fails validation for missing required fields', function () {
    $response = $this->actingAs($this->user)->post(route('levels.store'), []);

    $response->assertSessionHasErrors(['name', 'position']);
});
test('authorised user can view edit form', function () {
    $level = Level::factory()->create();

    $response = $this->actingAs($this->user)->get(route('levels.edit', $level));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Levels/Edit')
        ->where('level.id', $level->id)
        ->where('level.name', $level->name));
});
test('authorised user can update level', function () {
    $level = Level::factory()->create(['name' => 'Old Name', 'position' => 5]);

    $response = $this->actingAs($this->user)->put(route('levels.update', $level), [
        'name' => 'New Name',
        'position' => 3,
    ]);

    $response->assertRedirect(route('levels.index'));
    $this->assertDatabaseHas('levels', ['id' => $level->id, 'name' => 'New Name', 'position' => 3]);
});
test('authorised user can delete level', function () {
    $level = Level::factory()->create();

    $response = $this->actingAs($this->user)->delete(route('levels.destroy', $level));

    $response->assertRedirect(route('levels.index'));
    $this->assertSoftDeleted('levels', ['id' => $level->id]);
});
test('delete is blocked when level has branches', function () {
    $level = Level::factory()->create();
    Branch::factory()->create(['level_id' => $level->id]);

    $response = $this->actingAs($this->user)->delete(route('levels.destroy', $level));

    $response->assertRedirect();
    $this->assertDatabaseHas('levels', ['id' => $level->id]);
});
