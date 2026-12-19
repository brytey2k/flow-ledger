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

/** Billing switched on, with what it last sent for the test tenant. */
function billingSentForLandlord(array $features): void
{
    config(['billing.enabled' => true, 'billing.url' => 'https://billing.test']);
    test()->tenant->forceFill(['idp_tenant_id' => 'iam-landlord-test'])->saveQuietly();
    App\Models\Landlord\TenantEntitlement::factory()->create(['tenant_id' => test()->tenant->id, 'version' => 3, 'features' => $features, 'limits' => ['staff' => 25]]);
}

test('index shows what billing sent and how it differs from the tenant\'s flags, without locking them', function () {
    billingSentForLandlord(['multiCurrency' => true, 'ussd' => false]);
    Laravel\Pennant\Feature::for($this->tenant)->deactivate(App\Features\MultiCurrency::class);
    Laravel\Pennant\Feature::for($this->tenant)->deactivate(App\Features\Ussd::class);

    $billing = $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.tenants.feature-flags.index', $this->tenant))
        ->assertOk()
        ->inertiaProps('billing');
    $comparison = collect($billing['comparison'])->keyBy('value');

    expect($billing['handedToBilling'])->toBeFalse()
        ->and($billing['managed'])->toBeFalse()
        ->and($billing['lockedFlags'])->toBe([])
        ->and($billing['accountUrl'])->toBe('https://billing.test/accounts?q=iam-landlord-test')
        ->and($billing['entitlement'])->toMatchArray(['version' => 3, 'status' => 'active', 'staffLimit' => 25])
        ->and($comparison[FeatureFlag::MultiCurrency->value])->toMatchArray(['billing' => true, 'tenant' => false])
        ->and($comparison[FeatureFlag::Ussd->value])->toMatchArray(['billing' => false, 'tenant' => false])
        ->and($comparison[FeatureFlag::AccountingIntegration->value]['billing'])->toBeNull()
        ->and($comparison->has(FeatureFlag::LocalAuth->value))->toBeFalse();
});

test('index shows nothing from billing before it has sent anything', function () {
    $billing = $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.tenants.feature-flags.index', $this->tenant))
        ->inertiaProps('billing');

    expect($billing['entitlement'])->toBeNull()->and($billing['comparison'])->toBe([])->and($billing['enabled'])->toBeFalse();
});

test('handing a tenant to billing applies what billing sent and locks billing\'s flags', function () {
    billingSentForLandlord(['multiCurrency' => true]);
    Laravel\Pennant\Feature::for($this->tenant)->deactivate(App\Features\MultiCurrency::class);

    $this->actingAs($this->landlordUser, 'landlord')
        ->put(route('landlord.tenants.billing-managed.update', $this->tenant), ['billing_managed' => '1'])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(Laravel\Pennant\Feature::for($this->tenant)->active(App\Features\BillingManaged::class))->toBeTrue()
        ->and(Laravel\Pennant\Feature::for($this->tenant)->active(App\Features\MultiCurrency::class))->toBeTrue();

    $locked = $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.tenants.feature-flags.index', $this->tenant))
        ->inertiaProps('billing.lockedFlags');

    expect($locked)->toContain(FeatureFlag::MultiCurrency->value, FeatureFlag::UssdOwnCodes->value)
        ->not->toContain(FeatureFlag::LocalAuth->value, FeatureFlag::VerifyLoginWithIdp->value, FeatureFlag::DelegateIdentityToIdp->value);
});

test('taking a tenant back from billing leaves its flags as they are', function () {
    billingSentForLandlord(['multiCurrency' => true]);
    Laravel\Pennant\Feature::for($this->tenant)->activate(App\Features\BillingManaged::class);
    Laravel\Pennant\Feature::for($this->tenant)->deactivate(App\Features\MultiCurrency::class);

    $this->actingAs($this->landlordUser, 'landlord')
        ->put(route('landlord.tenants.billing-managed.update', $this->tenant), ['billing_managed' => '0'])
        ->assertRedirect();

    expect(Laravel\Pennant\Feature::for($this->tenant)->active(App\Features\BillingManaged::class))->toBeFalse()
        ->and(Laravel\Pennant\Feature::for($this->tenant)->active(App\Features\MultiCurrency::class))->toBeFalse();
});

test('while billing manages a tenant, saving its flags changes only the sign-in ones', function () {
    billingSentForLandlord(['multiCurrency' => true]);
    Laravel\Pennant\Feature::for($this->tenant)->activate(App\Features\BillingManaged::class);
    Laravel\Pennant\Feature::for($this->tenant)->activate(App\Features\MultiCurrency::class);
    Laravel\Pennant\Feature::for($this->tenant)->deactivate(App\Features\LocalAuth::class);

    $this->actingAs($this->landlordUser, 'landlord')
        ->put(route('landlord.tenants.feature-flags.update', $this->tenant), ['flags' => [FeatureFlag::LocalAuth->value]])
        ->assertRedirect();

    expect(Laravel\Pennant\Feature::for($this->tenant)->active(App\Features\MultiCurrency::class))->toBeTrue()
        ->and(Laravel\Pennant\Feature::for($this->tenant)->active(App\Features\LocalAuth::class))->toBeTrue();
});

test('a change for every tenant doesn\'t reach the flags billing sets for the tenants it manages', function () {
    billingSentForLandlord(['multiCurrency' => true]);
    Laravel\Pennant\Feature::for($this->tenant)->activate(App\Features\BillingManaged::class);

    $this->actingAs($this->landlordUser, 'landlord')
        ->post(route('landlord.feature-flags.bulk-update'), ['flag' => FeatureFlag::MultiCurrency->value, 'action' => 'disable'])
        ->assertRedirect();

    expect(Laravel\Pennant\Feature::for($this->tenant)->active(App\Features\MultiCurrency::class))->toBeTrue();
});
