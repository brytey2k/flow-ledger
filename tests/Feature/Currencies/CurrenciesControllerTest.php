<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\Currency;
use Inertia\Testing\AssertableInertia as Assert;

test('guest is redirected from index', function () {
    $response = $this->get(route('currencies.index'));

    $response->assertRedirect(route('login'));
});
test('guest is redirected from create', function () {
    $response = $this->get(route('currencies.create'));

    $response->assertRedirect(route('login'));
});
test('guest cannot post to store', function () {
    $response = $this->post(route('currencies.store'), [
        'name' => 'US Dollar',
        'short_name' => 'USD',
        'symbol' => '$',
    ]);

    $response->assertRedirect(route('login'));
});
test('user without access permission cannot view index', function () {
    $this->role->revokePermissionTo(PermissionKey::AccessCurrencies->value);

    $response = $this->actingAs($this->user)->get(route('currencies.index'));

    $response->assertForbidden();
});
test('user without create permission cannot access create form', function () {
    $this->role->revokePermissionTo(PermissionKey::CreateCurrency->value);

    $response = $this->actingAs($this->user)->get(route('currencies.create'));

    $response->assertForbidden();
});
test('authorised user can view index', function () {
    $response = $this->actingAs($this->user)->get(route('currencies.index'));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Currencies/Index')
        ->has('currencies')
        ->where('query', null)
        ->where('can', ['create' => true, 'edit' => true, 'delete' => true, 'manageDenominations' => true]));
});
test('index sends each currency, ordered by code', function () {
    $later = Currency::factory()->create(['name' => 'Zed Test', 'short_name' => 'ZZB', 'symbol' => 'Z']);
    $earlier = Currency::factory()->create(['name' => 'Zed Earlier', 'short_name' => 'ZZA', 'symbol' => 'Y', 'created_at' => '2026-03-01 14:30:00']);

    $currencies = collect($this->actingAs($this->user)->get(route('currencies.index'))->inertiaProps('currencies'))
        ->whereIn('id', [$later->id, $earlier->id])
        ->values();

    expect($currencies->pluck('shortName')->all())->toBe(['ZZA', 'ZZB'])
        ->and($currencies[0])->toBe([
            'id' => $earlier->id,
            'name' => 'Zed Earlier',
            'shortName' => 'ZZA',
            'symbol' => 'Y',
            'createdAt' => '2026-03-01T14:30:00+00:00',
        ]);
});
test('index filters currencies by the search', function () {
    Currency::factory()->create(['name' => 'Searchable Money', 'short_name' => 'SRM']);
    Currency::factory()->create(['name' => 'Other Money', 'short_name' => 'OTM']);

    $this->actingAs($this->user)
        ->get(route('currencies.index', ['q' => 'searchable']))
        ->assertInertia(fn(Assert $page) => $page
            ->where('query', 'searchable')
            ->where('currencies', fn($currencies) => collect($currencies)->pluck('name')->all() === ['Searchable Money']));
});
test('a user who may not add, delete or open denominations is not offered it', function () {
    $this->role->revokePermissionTo([
        PermissionKey::CreateCurrency->value,
        PermissionKey::DeleteCurrency->value,
        PermissionKey::ManageCurrencyDenominations->value,
    ]);

    $this->actingAs($this->user)
        ->get(route('currencies.index'))
        ->assertInertia(fn(Assert $page) => $page
            ->where('can', ['create' => false, 'edit' => true, 'delete' => false, 'manageDenominations' => false]));
});
test('authorised user can view create form', function () {
    $response = $this->actingAs($this->user)->get(route('currencies.create'));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page->component('Tenant/Currencies/Create'));
});
test('authorised user can store currency', function () {
    $response = $this->actingAs($this->user)->post(route('currencies.store'), [
        'name' => 'US Dollar',
        'short_name' => 'USD',
        'symbol' => '$',
    ]);

    $response->assertRedirect(route('currencies.index'));
    $this->assertDatabaseHas('currencies', ['name' => 'US Dollar', 'short_name' => 'USD', 'symbol' => '$']);
});
test('store fails validation for missing required fields', function () {
    $response = $this->actingAs($this->user)->post(route('currencies.store'), []);

    $response->assertSessionHasErrors(['name', 'short_name', 'symbol']);
});
test('authorised user can view edit form', function () {
    $currency = Currency::factory()->create();

    $response = $this->actingAs($this->user)->get(route('currencies.edit', $currency));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Currencies/Edit')
        ->where('currency.id', $currency->id)
        ->where('currency.shortName', $currency->short_name)
        ->where('can.delete', true));
});
test('edit does not offer deleting to a user who may not delete currencies', function () {
    $this->role->revokePermissionTo(PermissionKey::DeleteCurrency->value);
    $currency = Currency::factory()->create();

    $this->actingAs($this->user)
        ->get(route('currencies.edit', $currency))
        ->assertInertia(fn(Assert $page) => $page->where('can.delete', false));
});
test('authorised user can update currency', function () {
    $currency = Currency::factory()->create();

    $response = $this->actingAs($this->user)->put(route('currencies.update', $currency), [
        'name' => 'Euro',
        'short_name' => 'EUR',
        'symbol' => '€',
    ]);

    $response->assertRedirect(route('currencies.index'));
    $this->assertDatabaseHas('currencies', [
        'id' => $currency->id,
        'name' => 'Euro',
        'short_name' => 'EUR',
        'symbol' => '€',
    ]);
});
test('authorised user can delete currency', function () {
    $currency = Currency::factory()->create();

    $response = $this->actingAs($this->user)->delete(route('currencies.destroy', $currency));

    $response->assertRedirect(route('currencies.index'));
    $this->assertSoftDeleted('currencies', ['id' => $currency->id]);
});
