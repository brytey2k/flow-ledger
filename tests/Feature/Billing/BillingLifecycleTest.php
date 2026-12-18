<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);

use App\Features\BillingManaged;
use App\Models\Landlord\TenantEntitlement;
use App\Models\Role;
use App\Models\Tenant\Department;
use App\Models\Tenant\Staff;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Pennant\Feature;

beforeEach(function () {
    config(['billing.enabled' => true, 'billing.url' => 'https://billing.test']);
    Feature::for($this->tenant)->activate(BillingManaged::class);
});

/** @param array<string, mixed> $attributes */
function billingSent(array $attributes = []): TenantEntitlement
{
    TenantEntitlement::query()->where('tenant_id', test()->tenant->id)->delete();

    return TenantEntitlement::factory()->create(['tenant_id' => test()->tenant->id, ...$attributes]);
}

function makeAdministrator(): void
{
    $role = Role::query()->firstOrCreate(['name' => config()->string('roles.system_admin_name'), 'guard_name' => 'web']);
    test()->user->assignRole($role);
}

/** @return array{kind: string, message: string, payUrl: string|null}|null */
function billingNotice(): array|null
{
    return test()->actingAs(test()->user)->get(route('dashboard'))->assertOk()->inertiaProps('shell.billing');
}

test('on hold, adding or changing anything is refused', function () {
    billingSent(['status' => 'suspended', 'read_only' => true]);

    $this->actingAs($this->user)
        ->from(route('departments.index'))
        ->post(route('departments.store'), ['name' => 'Billing Logistics 1'])
        ->assertRedirect(route('departments.index'))
        ->assertSessionHas('error', __('billing.read_only.refused'));

    expect(Department::query()->where('name', 'Billing Logistics 1')->exists())->toBeFalse();
});

test('on hold, a JSON call to change something gets 403', function () {
    billingSent(['status' => 'cancelled', 'read_only' => true]);

    $this->actingAs($this->user)
        ->postJson(route('departments.store'), ['name' => 'Billing Logistics 2'])
        ->assertForbidden()
        ->assertJson(['message' => __('billing.read_only.refused')]);
});

test('on hold, people can still look, export and sign out', function () {
    billingSent(['status' => 'suspended', 'read_only' => true]);

    $this->actingAs($this->user)->get(route('departments.index'))->assertOk();
    $this->actingAs($this->user)->get(route('reports.export.cash-position'))->assertOk();
    $this->actingAs($this->user)->post(route('logout'))->assertRedirect();
    $this->assertGuest();
});

test('read-only only applies while billing manages the tenant and is switched on', function (Closure $change) {
    billingSent(['status' => 'suspended', 'read_only' => true]);
    $change($this);

    $this->actingAs($this->user)
        ->post(route('departments.store'), ['name' => 'Billing Logistics 3'])
        ->assertSessionHasNoErrors()
        ->assertSessionMissing('error');

    expect(Department::query()->where('name', 'Billing Logistics 3')->exists())->toBeTrue();
})->with([
    'not managed' => [fn($test) => Feature::for($test->tenant)->deactivate(BillingManaged::class)],
    'billing switched off' => [fn() => config(['billing.enabled' => false])],
]);

test('past due shows administrators a banner with the pay link', function () {
    makeAdministrator();
    billingSent(['status' => 'past_due']);

    expect(billingNotice())->toBe(['kind' => 'past_due', 'message' => __('billing.past_due'), 'payUrl' => 'https://billing.test/pay']);
});

test('past due shows nothing to people who are not administrators', function () {
    billingSent(['status' => 'past_due']);

    expect(billingNotice())->toBeNull();
});

test('on hold shows everyone a notice, with the pay link only for administrators', function () {
    billingSent(['status' => 'suspended', 'read_only' => true]);

    expect(billingNotice())->toBe(['kind' => 'read_only', 'message' => __('billing.read_only.notice'), 'payUrl' => null]);

    makeAdministrator();

    expect(billingNotice())->toMatchArray(['kind' => 'read_only', 'payUrl' => 'https://billing.test/pay']);
});

test('more active staff than the plan covers warns administrators with an upgrade link, and blocks nothing', function () {
    makeAdministrator();
    Staff::query()->delete();
    Staff::factory()->count(3)->create(['branch_id' => $this->branch->id]);
    billingSent(['limits' => ['staff' => 2]]);

    expect(billingNotice())->toBe([
        'kind' => 'over_limit',
        'message' => __('billing.over_limit', ['count' => 3, 'limit' => 2]),
        'payUrl' => 'https://billing.test/pay',
    ]);

    $this->actingAs($this->user)->post(route('departments.store'), ['name' => 'Billing Logistics 4'])->assertSessionMissing('error');
    expect(Department::query()->where('name', 'Billing Logistics 4')->exists())->toBeTrue();
});

test('within the limit, or with none, there is no notice', function (int|null $limit) {
    makeAdministrator();
    Staff::query()->delete();
    Staff::factory()->count(2)->create(['branch_id' => $this->branch->id]);
    billingSent(['limits' => ['staff' => $limit]]);

    expect(billingNotice())->toBeNull();
})->with([
    'at the limit' => 2,
    'no limit' => null,
]);

test('nothing shows while billing does not manage the tenant', function () {
    makeAdministrator();
    Feature::for($this->tenant)->deactivate(BillingManaged::class);
    billingSent(['status' => 'past_due']);

    $this->actingAs($this->user)->get(route('dashboard'))
        ->assertInertia(fn(Assert $page) => $page->where('shell.billing', null));
});
