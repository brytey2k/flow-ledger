<?php

declare(strict_types=1);

uses(Tests\LandlordTestCase::class);
use App\Enums\Tenant\PermissionCategory;
use App\Enums\Tenant\PermissionKey;

test('guest cannot view the permissions catalogue', function () {
    $this->get(route('landlord.permissions.index'))->assertRedirect(route('landlord.login'));
});
test('landlord can view every permission grouped by category', function () {
    $response = $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.permissions.index'));

    $response->assertOk();
    $response->assertViewIs('landlord.permissions.index');
    $response->assertViewHas('totalPermissions', count(PermissionKey::cases()));

    /** @var array<int, array{category: PermissionCategory, permissions: array<int, PermissionKey>}> $groups */
    $groups = $response->viewData('groups');
    $listed = collect($groups)->flatMap(fn(array $group) => $group['permissions']);
    expect($listed)->toHaveCount(count(PermissionKey::cases()));

    foreach ($groups as $group) {
        expect($group['permissions'])->not->toBeEmpty();
        foreach ($group['permissions'] as $permission) {
            expect($permission->category())->toBe($group['category']);
        }
    }

    foreach (PermissionKey::cases() as $permission) {
        $response->assertSee($permission->value);
    }
    $response->assertSee(PermissionCategory::Users->label());
});
test('landlord sidebar links to the permissions catalogue', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.tenants.index'))
        ->assertOk()
        ->assertSee(route('landlord.permissions.index'), false)
        ->assertSee(__('navigation.permissions'));
});
test('the permissions catalogue offers no way to change permissions', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.permissions.index'))
        ->assertOk()
        ->assertDontSee('name="permissions[]"', false)
        ->assertDontSee('type="checkbox"', false)
        ->assertDontSee('name="_method"', false);
});
