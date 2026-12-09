<?php

declare(strict_types=1);

uses(Tests\LandlordTestCase::class);
use App\Enums\FeatureFlag;
use Inertia\Testing\AssertableInertia as Assert;

test('overview renders for authenticated user', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.feature-flags.index'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Landlord/FeatureFlags/Index')
            ->has('flags', count(FeatureFlag::cases()))
            ->where('flags.0', ['value' => FeatureFlag::MultiCurrency->value, 'label' => 'Multi-Currency', 'enabled' => false])
            ->where('tenants', fn($tenants) => collect($tenants)->contains(fn(array $tenant) => $tenant['id'] === $this->tenant->id && $tenant['suspended'] === false)));
});
test('index renders flags for tenant', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.tenants.feature-flags.index', $this->tenant))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Landlord/Tenants/FeatureFlags')
            ->where('tenant.id', $this->tenant->id)
            ->has('flags', count(FeatureFlag::cases()))
            ->where('flags', fn($flags) => collect($flags)->pluck('value')->all() === array_map(fn(FeatureFlag $flag) => $flag->value, FeatureFlag::cases())));
});
test('index marks the flags that are on for the tenant', function () {
    app(App\Interfaces\FeatureFlagServiceInterface::class)->activate(FeatureFlag::LocalAuth, $this->tenant);
    app(App\Interfaces\FeatureFlagServiceInterface::class)->deactivate(FeatureFlag::MultiCurrency, $this->tenant);

    $flags = collect($this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.tenants.feature-flags.index', $this->tenant))
        ->inertiaProps('flags'))->keyBy('value');

    expect($flags[FeatureFlag::LocalAuth->value]['enabled'])->toBeTrue()
        ->and($flags[FeatureFlag::MultiCurrency->value]['enabled'])->toBeFalse();
});
test('update activates selected flags', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->put(route('landlord.tenants.feature-flags.update', $this->tenant), [
            'flags' => [FeatureFlag::LocalAuth->value],
        ])
        ->assertRedirect()
        ->assertSessionHas('success');
});
test('update with no flags deactivates all', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->put(route('landlord.tenants.feature-flags.update', $this->tenant), [
            'flags' => [],
        ])
        ->assertRedirect()
        ->assertSessionHas('success');
});
test('bulk update enables flag for all tenants', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->post(route('landlord.feature-flags.bulk-update'), [
            'flag' => FeatureFlag::LocalAuth->value,
            'action' => 'enable',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');
});
test('bulk update disables flag for all tenants', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->post(route('landlord.feature-flags.bulk-update'), [
            'flag' => FeatureFlag::LocalAuth->value,
            'action' => 'disable',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');
});
