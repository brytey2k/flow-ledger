<?php

declare(strict_types=1);

uses(Tests\LandlordTestCase::class);
use App\Models\Tenant;
use App\Models\Tenant\User;
use App\Services\IdpTenantService;
use App\Services\NewTenantSetupService;
use App\Services\TenantImpersonationService;
use App\Services\TenantResetService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Stancl\Tenancy\Database\Models\ImpersonationToken;
use Stancl\Tenancy\Jobs\DeleteDatabase;

test('guest is redirected from index', function () {
    $this->get(route('landlord.tenants.index'))->assertRedirect();
});
test('guest is redirected from create', function () {
    $this->get(route('landlord.tenants.create'))->assertRedirect();
});
test('authenticated user can view tenants index', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.tenants.index'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Landlord/Tenants/Index')
            ->where('query', null)
            ->where('status', null)
            ->where('tenants', fn($tenants) => collect($tenants)->contains(fn(array $tenant) => $tenant['id'] === $this->tenant->id)));
});
test('tenants index sends each tenant with its domains, status and IdP link', function () {
    $this->tenant->update(['idp_tenant_id' => '42', 'is_suspended' => true]);
    $this->mock(IdpTenantService::class)->shouldReceive('getTenantNamesById')->once()->andReturn(['42' => 'Acme IdP']);

    $row = collect($this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.tenants.index', ['status' => 'suspended']))
        ->inertiaProps('tenants'))->firstWhere('id', $this->tenant->id);

    expect($row)->not->toBeNull()
        ->and($row['name'])->toBe((string) $this->tenant->name)
        ->and($row['domains'])->toBe($this->tenant->domains()->pluck('domain')->all())
        ->and($row['suspended'])->toBeTrue()
        ->and($row['idpLinked'])->toBeTrue()
        ->and($row['idpTenantName'])->toBe('Acme IdP');
});
test('tenants index filtered to active leaves suspended tenants out', function () {
    $this->tenant->update(['is_suspended' => true]);

    $ids = collect($this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.tenants.index', ['status' => 'active']))
        ->inertiaProps('tenants'))->pluck('id');

    expect($ids)->not->toContain($this->tenant->id);
});
test('authenticated user can view create form', function () {
    $this->mock(IdpTenantService::class)
        ->shouldReceive('listTenants')
        ->once()
        ->andReturn([['id' => 1, 'name' => 'Idp Tenant', 'slug' => 'idp-tenant']]);

    $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.tenants.create'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Landlord/Tenants/Create')
            ->where('idpTenants', [['id' => '1', 'name' => 'Idp Tenant', 'slug' => 'idp-tenant']]));
});
test('create form degrades to empty list when idp call fails', function () {
    $this->mock(IdpTenantService::class)
        ->shouldReceive('listTenants')
        ->once()
        ->andThrow(new RuntimeException('IDP unreachable'));

    $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.tenants.create'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page->component('Landlord/Tenants/Create')->where('idpTenants', []));
});
test('can suspend tenant', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->post(route('landlord.tenants.suspend', $this->tenant))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($this->tenant->fresh()->isSuspended())->toBeTrue();
});
test('can unsuspend tenant', function () {
    $this->tenant->update(['is_suspended' => true]);

    $this->actingAs($this->landlordUser, 'landlord')
        ->post(route('landlord.tenants.unsuspend', $this->tenant))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($this->tenant->fresh()->isSuspended())->toBeFalse();
});
test('destroy fails when name does not match', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->delete(route('landlord.tenants.destroy', $this->tenant), [
            'confirm_tenant_name' => 'WrongName',
        ])
        ->assertRedirect(route('landlord.tenants.index'))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('tenants', ['id' => $this->tenant->id]);
});
test('destroy deletes tenant when name matches', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->delete(route('landlord.tenants.destroy', $this->tenant), [
            'confirm_tenant_name' => 'Landlord Test Tenant',
            'delete_database' => false,
        ])
        ->assertRedirect(route('landlord.tenants.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('tenants', ['id' => $this->tenant->id]);
});
test('store creates tenant when valid data provided', function () {
    $this->mock(NewTenantSetupService::class)
        ->shouldReceive('createTenant')
        ->once()
        ->with('new-test-tenant', 'New Test Tenant', 'admin@newtest.com', 'Sturdy-Pass-2026!', null);

    $this->actingAs($this->landlordUser, 'landlord')
        ->post(route('landlord.tenants.store'), [
            'id' => 'new-test-tenant',
            'name' => 'New Test Tenant',
            'admin_email' => 'admin@newtest.com',
            'admin_password' => 'Sturdy-Pass-2026!',
        ])
        ->assertRedirect(route('landlord.tenants.index'))
        ->assertSessionHas('success');
});
test('store passes idp tenant id through to service', function () {
    $this->mock(NewTenantSetupService::class)
        ->shouldReceive('createTenant')
        ->once()
        ->with('new-test-tenant', 'New Test Tenant', 'admin@newtest.com', 'Sturdy-Pass-2026!', '42');

    $this->actingAs($this->landlordUser, 'landlord')
        ->post(route('landlord.tenants.store'), [
            'id' => 'new-test-tenant',
            'name' => 'New Test Tenant',
            'admin_email' => 'admin@newtest.com',
            'admin_password' => 'Sturdy-Pass-2026!',
            'idp_tenant_id' => '42',
        ])
        ->assertRedirect(route('landlord.tenants.index'))
        ->assertSessionHas('success');
});
test('store rejects duplicate idp tenant id', function () {
    $this->tenant->update(['idp_tenant_id' => '99']);

    $this->actingAs($this->landlordUser, 'landlord')
        ->post(route('landlord.tenants.store'), [
            'id' => 'new-test-tenant',
            'name' => 'New Test Tenant',
            'admin_email' => 'admin@newtest.com',
            'admin_password' => 'Sturdy-Pass-2026!',
            'idp_tenant_id' => '99',
        ])
        ->assertSessionHasErrors('idp_tenant_id');
});
test('guest is redirected from edit', function () {
    $this->get(route('landlord.tenants.edit', $this->tenant))->assertRedirect();
});
test('authenticated user can view edit form', function () {
    $this->mock(IdpTenantService::class)
        ->shouldReceive('listTenants')
        ->once()
        ->andReturn([['id' => 1, 'name' => 'Idp Tenant', 'slug' => 'idp-tenant']]);

    $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.tenants.edit', $this->tenant))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Landlord/Tenants/Edit')
            ->where('id', $this->tenant->id)
            ->where('name', (string) $this->tenant->name)
            ->where('idpTenants', [['id' => '1', 'name' => 'Idp Tenant', 'slug' => 'idp-tenant']]));
});
test('edit form degrades to empty list when idp call fails', function () {
    $this->mock(IdpTenantService::class)
        ->shouldReceive('listTenants')
        ->once()
        ->andThrow(new RuntimeException('IDP unreachable'));

    $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.tenants.edit', $this->tenant))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page->component('Landlord/Tenants/Edit')->where('idpTenants', []));
});
test('update saves tenant details', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->put(route('landlord.tenants.update', $this->tenant), [
            'name' => 'Renamed Tenant',
            'idp_tenant_id' => '7',
        ])
        ->assertRedirect(route('landlord.tenants.index'))
        ->assertSessionHas('success');

    $this->tenant->refresh();
    expect($this->tenant->name)->toBe('Renamed Tenant');
    expect($this->tenant->idp_tenant_id)->toBe('7');
});
test('update allows clearing idp tenant id', function () {
    $this->tenant->update(['idp_tenant_id' => '7']);

    $this->actingAs($this->landlordUser, 'landlord')
        ->put(route('landlord.tenants.update', $this->tenant), [
            'name' => 'Renamed Tenant',
        ])
        ->assertRedirect(route('landlord.tenants.index'))
        ->assertSessionHas('success');

    expect($this->tenant->refresh()->idp_tenant_id)->toBeNull();
});
test('update requires name', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->put(route('landlord.tenants.update', $this->tenant), [
            'name' => '',
        ])
        ->assertSessionHasErrors('name');
});
test('update rejects idp tenant id already used by another tenant', function () {
    $otherTenant = new Tenant(['id' => 'other-tenant', 'name' => 'Other Tenant', 'idp_tenant_id' => '55']);
    $otherTenant->saveQuietly();

    $this->actingAs($this->landlordUser, 'landlord')
        ->put(route('landlord.tenants.update', $this->tenant), [
            'name' => 'Renamed Tenant',
            'idp_tenant_id' => '55',
        ])
        ->assertSessionHasErrors('idp_tenant_id');
});
test('update allows keeping own idp tenant id', function () {
    $this->tenant->update(['idp_tenant_id' => '7']);

    $this->actingAs($this->landlordUser, 'landlord')
        ->put(route('landlord.tenants.update', $this->tenant), [
            'name' => 'Renamed Tenant',
            'idp_tenant_id' => '7',
        ])
        ->assertRedirect(route('landlord.tenants.index'))
        ->assertSessionHas('success');
});
test('reset fails when name does not match', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->post(route('landlord.tenants.reset', $this->tenant), [
            'confirm_tenant_name' => 'WrongName',
        ])
        ->assertRedirect(route('landlord.tenants.index'))
        ->assertSessionHas('error');
});
test('reset succeeds when name matches', function () {
    $this->mock(TenantResetService::class)
        ->shouldReceive('reset')
        ->once();

    $this->actingAs($this->landlordUser, 'landlord')
        ->post(route('landlord.tenants.reset', $this->tenant), [
            'confirm_tenant_name' => 'Landlord Test Tenant',
        ])
        ->assertRedirect(route('landlord.tenants.index'))
        ->assertSessionHas('success');
});
test('reset redirects with error when service throws', function () {
    $this->mock(TenantResetService::class)
        ->shouldReceive('reset')
        ->once()
        ->andThrow(new RuntimeException('Reset failed'));

    $this->actingAs($this->landlordUser, 'landlord')
        ->post(route('landlord.tenants.reset', $this->tenant), [
            'confirm_tenant_name' => 'Landlord Test Tenant',
        ])
        ->assertRedirect(route('landlord.tenants.index'))
        ->assertSessionHas('error');
});
test('destroy with delete database true dispatches job', function () {
    Bus::fake();

    $this->actingAs($this->landlordUser, 'landlord')
        ->delete(route('landlord.tenants.destroy', $this->tenant), [
            'confirm_tenant_name' => 'Landlord Test Tenant',
            'delete_database' => true,
        ])
        ->assertRedirect(route('landlord.tenants.index'))
        ->assertSessionHas('success');

    Bus::assertDispatched(DeleteDatabase::class);
});
test('guest cannot view select user page', function () {
    $this->get(route('landlord.tenants.select-user', $this->tenant))->assertRedirect();
});
test('authenticated landlord can view select user page', function () {
    $this->mock(TenantImpersonationService::class)
        ->shouldReceive('getTenantUsersPaginated')
        ->once()
        ->andReturn(new LengthAwarePaginator([], 0, 15, 1));

    $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.tenants.select-user', $this->tenant))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Landlord/Tenants/SelectUser')
            ->where('tenant.id', $this->tenant->id)
            ->where('users', [])
            ->where('pagination.total', 0)
            ->has('csrfToken'));
});
test('select user page lists each user with their branch', function () {
    $user = (new User())->forceFill(['id' => 7, 'first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'ada@example.com']);
    $user->setRelation('branch', null);
    $this->mock(TenantImpersonationService::class)
        ->shouldReceive('getTenantUsersPaginated')
        ->once()
        ->andReturn(new LengthAwarePaginator([$user], 1, 15, 1));

    $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.tenants.select-user', $this->tenant))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('users', [['id' => 7, 'name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'branch' => null]])
            ->where('csrfToken', session()->token()));
});
test('guest cannot post impersonate', function () {
    $this->post(route('landlord.impersonate', $this->tenant), [
        'user_identifier' => 'admin@example.com',
    ])->assertRedirect();
});
test('impersonate requires user identifier', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->post(route('landlord.impersonate', $this->tenant), [])
        ->assertSessionHasErrors('user_identifier');
});
test('impersonate returns error when user not found', function () {
    $this->mock(TenantImpersonationService::class)
        ->shouldReceive('findTenantUser')
        ->once()
        ->andReturn(null);

    $this->actingAs($this->landlordUser, 'landlord')
        ->post(route('landlord.impersonate', $this->tenant), [
            'user_identifier' => 'notfound@example.com',
        ])
        ->assertRedirect()
        ->assertSessionHas('error', __('flash.landlord.impersonate_user_not_found'));
});
test('impersonate returns error when tenant has no domain', function () {
    $this->mock(TenantImpersonationService::class)
        ->shouldReceive('findTenantUser')
        ->once()
        ->andReturn(new User());

    $this->actingAs($this->landlordUser, 'landlord')
        ->post(route('landlord.impersonate', $this->tenant), [
            'user_identifier' => 'admin@example.com',
        ])
        ->assertRedirect()
        ->assertSessionHas('error', __('flash.landlord.impersonate_no_domain'));
});
test('impersonate errors are in the admin\'s language', function () {
    app()->setLocale('fr');

    expect(__('flash.landlord.impersonate_user_not_found'))->toBe('Utilisateur introuvable dans ce locataire.')
        ->and(__('flash.landlord.impersonate_no_domain'))->not->toBe('flash.landlord.impersonate_no_domain');
});
test('impersonate redirects to tenant domain url with token', function () {
    $domain = $this->tenant->domains()->create(['domain' => 'test-' . Str::random(6) . '.localhost']);

    $fakeToken = new ImpersonationToken();
    $fakeToken->token = Str::random(128);

    $mock = $this->mock(TenantImpersonationService::class);
    $mock->shouldReceive('findTenantUser')->once()->andReturn(new User());
    $mock->shouldReceive('createImpersonationToken')->once()->andReturn($fakeToken);

    $response = $this->actingAs($this->landlordUser, 'landlord')
        ->post(route('landlord.impersonate', $this->tenant), [
            'user_identifier' => 'admin@example.com',
        ]);

    $response->assertRedirect();
    $this->assertStringContainsString($domain->domain . '/impersonate/' . $fakeToken->token, $response->headers->get('Location'));
});
test('the impersonate page lets its forms follow the redirect to the workspace, even on a custom domain', function () {
    $this->tenant->domains()->create(['domain' => 'test-' . Str::random(6) . '.' . config('app.central_url')]);
    $custom = $this->tenant->domains()->create(['domain' => 'attendance-' . Str::random(6) . '.example.net', 'is_primary' => true]);

    $this->mock(TenantImpersonationService::class)
        ->shouldReceive('getTenantUsersPaginated')
        ->once()
        ->andReturn(new LengthAwarePaginator([], 0, 15, 1));

    $formAction = $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.tenants.select-user', $this->tenant))
        ->headers->get('Content-Security-Policy');

    expect($formAction)->toContain(" {$custom->domain}");
});
test('other console pages do not let forms lead to workspaces', function () {
    $custom = $this->tenant->domains()->create(['domain' => 'attendance-' . Str::random(6) . '.example.net', 'is_primary' => true]);
    $this->mock(IdpTenantService::class)->shouldReceive('getTenantNamesById')->andReturn([]);

    $formAction = $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.tenants.index'))
        ->headers->get('Content-Security-Policy');

    expect($formAction)->not->toContain($custom->domain);
});
test('impersonate goes to the primary address when the workspace has others', function () {
    $this->tenant->domains()->create(['domain' => 'tunnel-' . Str::random(6) . '.example.net']);
    $primary = $this->tenant->domains()->create(['domain' => 'test-' . Str::random(6) . '.' . config('app.central_url'), 'is_primary' => true]);

    $fakeToken = new ImpersonationToken();
    $fakeToken->token = Str::random(128);

    $mock = $this->mock(TenantImpersonationService::class);
    $mock->shouldReceive('findTenantUser')->once()->andReturn(new User());
    $mock->shouldReceive('createImpersonationToken')->once()->andReturn($fakeToken);

    $response = $this->actingAs($this->landlordUser, 'landlord')
        ->post(route('landlord.impersonate', $this->tenant), ['user_identifier' => 'admin@example.com']);

    expect(parse_url((string) $response->headers->get('Location'), PHP_URL_HOST))->toBe($primary->domain);
});
test('create tenant page is the React form that draws the admin password requirements checklist', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.tenants.create'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page->component('Landlord/Tenants/Create'));

    expect(file_get_contents(resource_path('js/pages/Landlord/Tenants/Create.tsx')))->toContain('<PasswordRequirements inputId="admin_password"');
});
