<?php

declare(strict_types=1);

uses(Tests\LandlordTestCase::class);
use App\Enums\Tenant\PermissionCategory;
use App\Enums\Tenant\PermissionKey;
use Inertia\Testing\AssertableInertia as Assert;

test('guest cannot view the permissions catalogue', function () {
    $this->get(route('landlord.permissions.index'))->assertRedirect(route('landlord.login'));
});
test('landlord can view every permission grouped by category', function () {
    $response = $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.permissions.index'));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Landlord/Permissions/Index')
        ->where('totalPermissions', count(PermissionKey::cases())));

    /** @var list<array{category: string, label: string, permissions: list<array{key: string, label: string}>}> $groups */
    $groups = $response->inertiaProps('groups');
    $listed = collect($groups)->flatMap(fn(array $group) => $group['permissions'])->pluck('key');
    expect($listed->all())->toEqualCanonicalizing(array_map(fn(PermissionKey $permission) => $permission->value, PermissionKey::cases()));

    foreach ($groups as $group) {
        expect($group['permissions'])->not->toBeEmpty();
        foreach ($group['permissions'] as $permission) {
            expect(PermissionKey::from($permission['key'])->category()->value)->toBe($group['category'])
                ->and($permission['label'])->toBe(ucwords($permission['key']));
        }
    }

    expect(collect($groups)->firstWhere('category', PermissionCategory::Users->value)['label'])->toBe(PermissionCategory::Users->label());
});
test('landlord sidebar links to the permissions catalogue', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.tenants.index'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page->where('shell.menu.0.items', fn($items) => collect($items)->contains(
            fn(array $item) => $item['url'] === route('landlord.permissions.index') && $item['label'] === __('navigation.permissions'),
        )));
});
test('the permissions catalogue offers no way to change permissions', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.permissions.index'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Landlord/Permissions/Index')
            ->missing('permissionGroups')
            ->missing('selectedPermissionIds'));
});
