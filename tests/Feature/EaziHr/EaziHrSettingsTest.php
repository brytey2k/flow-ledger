<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\PermissionKey;
use App\Features\EaziHrIntegration;
use App\Services\SettingsService;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Pennant\Feature;

beforeEach(function () {
    config(['eazi-hr.allowed_hosts' => ['acme.eazi-hr.example.com'], 'eazi-hr.block_private_addresses' => false]);
    $this->tenant->forceFill(['idp_tenant_id' => 'idp-' . Str::lower(Str::random(8))])->save();
    Feature::for($this->tenant)->activate(EaziHrIntegration::class);
});
afterEach(function () {
    Feature::for($this->tenant)->forget(EaziHrIntegration::class);
});

test('the page shows the saved settings and the eazi-hr organisation', function () {
    app(SettingsService::class)->setEaziHrIntegrationSettings(['enabled' => true, 'client_id' => 'eazi-hr-client', 'base_url' => 'https://acme.eazi-hr.example.com']);

    $this->actingAs($this->user)
        ->get(route('eazi-hr-integration.edit'))
        ->assertInertia(fn(Assert $page) => $page
            ->component('Tenant/EaziHr/Settings')
            ->where('enabled', true)
            ->where('clientId', 'eazi-hr-client')
            ->where('baseUrl', 'https://acme.eazi-hr.example.com')
            ->where('resource', 'eazi-hr|' . $this->tenant->idp_tenant_id));
});
test('saving switches the integration on with the client and address', function () {
    $this->actingAs($this->user)
        ->put(route('eazi-hr-integration.update'), ['enabled' => '1', 'client_id' => ' eazi-hr-client ', 'base_url' => 'https://acme.eazi-hr.example.com/'])
        ->assertRedirect(route('eazi-hr-integration.edit'))
        ->assertSessionHas('success');

    expect(app(SettingsService::class)->getEaziHrIntegrationSettings())
        ->toBe(['enabled' => true, 'client_id' => 'eazi-hr-client', 'base_url' => 'https://acme.eazi-hr.example.com']);
});
test('switching it on needs a client id, and the address must be an allowed host', function () {
    $this->actingAs($this->user)
        ->put(route('eazi-hr-integration.update'), ['enabled' => '1', 'client_id' => '', 'base_url' => 'https://evil.example.com'])
        ->assertSessionHasErrors(['client_id', 'base_url']);

    expect(app(SettingsService::class)->getEaziHrIntegrationSettings()['enabled'])->toBeFalse();
});
test('the page is hidden while the landlord has not offered the integration', function () {
    Feature::for($this->tenant)->deactivate(EaziHrIntegration::class);

    $this->actingAs($this->user)->get(route('eazi-hr-integration.edit'))->assertNotFound();
    $this->actingAs($this->user)->put(route('eazi-hr-integration.update'), ['enabled' => '0'])->assertNotFound();
});
test('the page needs the manage eazi-hr integration permission', function () {
    $this->role->revokePermissionTo(PermissionKey::ManageEaziHrIntegration->value);

    $this->actingAs($this->user)->get(route('eazi-hr-integration.edit'))->assertForbidden();
    $this->actingAs($this->user)->put(route('eazi-hr-integration.update'), ['enabled' => '0'])->assertForbidden();
});
