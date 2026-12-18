<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);

use App\Enums\Tenant\PermissionKey;
use App\Features\Ussd;
use App\Features\UssdOwnCodes;
use App\Features\UssdSharedCodes;
use App\Models\Landlord\UssdChannel;
use App\Models\Landlord\UssdSessionLog;
use App\Models\Tenant;
use App\Services\SettingsService;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Pennant\Feature;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Feature::for($this->tenant)->activate(Ussd::class);
    Feature::for($this->tenant)->activate(UssdOwnCodes::class);
    $this->actingAs($this->user);
});

/** @param array<string, mixed> $overrides */
function codeDetails(array $overrides = []): array
{
    return ['name' => 'Main code', 'service_code' => '*928*624#', 'provider_user_id' => 'ACME', 'allowed_ips' => "203.0.113.7\n2001:db8::/32", ...$overrides];
}

/** The token in the callback URL shown on the page that follows. */
function shownToken(): string
{
    $url = '';
    test()->get(route('ussd-settings.edit'))->assertInertia(function (Assert $page) use (&$url) {
        $page->where('callback.url', function (string $value) use (&$url): bool {
            $url = $value;

            return true;
        })->etc();
    });
    expect($url)->toStartWith(rtrim(config('app.url'), '/') . '/api/ussd/arkesel/');

    return Str::afterLast($url, '/');
}

test('a code is added off, and its callback url is shown once', function () {
    $this->post(route('ussd-settings.codes.store'), ['name' => 'Main code'])->assertRedirect(route('ussd-settings.edit'));

    $code = UssdChannel::query()->where('tenant_id', $this->tenant->id)->sole();
    expect($code->is_active)->toBeFalse()->and($code->service_code)->toBeNull()
        ->and(UssdChannel::hashToken(shownToken()))->toBe($code->token_hash);

    $this->get(route('ussd-settings.edit'))->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Ussd/Settings')->where('callback', null)->has('codes', 1)->missing('codes.0.tokenHash')->etc());
    $this->post(route('ussd-settings.codes.store'), codeDetails(['is_active' => true]))->assertSessionHasNoErrors();
    expect(UssdChannel::query()->where('service_code', '*928*624#')->sole()->is_active)->toBeFalse();
    expect(Activity::query()->where('event', 'ussd.code_added')->orderBy('id')->firstOrFail()->properties->toJson())->not->toContain($code->token_hash);
});

test('a code is completed and turned on', function () {
    $code = UssdChannel::factory()->inactive()->create(['tenant_id' => $this->tenant->id, 'service_code' => null]);

    $this->put(route('ussd-settings.codes.update', $code), ['name' => 'Main code', 'is_active' => true])
        ->assertSessionHasErrors('service_code');
    $this->put(route('ussd-settings.codes.update', $code), codeDetails(['is_active' => true]))->assertSessionHasNoErrors();

    expect($code->refresh()->only('service_code', 'provider_user_id', 'allowed_ips', 'is_active'))->toBe([
        'service_code' => '*928*624#', 'provider_user_id' => 'ACME', 'allowed_ips' => ['203.0.113.7', '2001:db8::/32'], 'is_active' => true,
    ]);
});

test('codes that cannot work are refused', function (array $details, string $field) {
    $this->post(route('ussd-settings.codes.store'), codeDetails($details))->assertSessionHasErrors($field);
    expect(UssdChannel::query()->where('tenant_id', $this->tenant->id)->exists())->toBeFalse();
})->with([
    'no name' => [['name' => ''], 'name'],
    'not a ussd code' => [['service_code' => '928'], 'service_code'],
    'every ipv4 address' => [['allowed_ips' => '0.0.0.0/0'], 'allowed_ips'],
    'every ipv6 address' => [['allowed_ips' => '::/0'], 'allowed_ips'],
    'a range that is too long' => [['allowed_ips' => '203.0.113.0/33'], 'allowed_ips'],
    'a host name' => [['allowed_ips' => "203.0.113.7\narkesel.com"], 'allowed_ips'],
]);

test('an owner adds a code once, whoever else has added it', function () {
    $other = new Tenant(['id' => 'ussd-' . Str::lower(Str::random(10)), 'name' => 'Beta']);
    $other->saveQuietly();
    UssdChannel::factory()->create(['service_code' => '*928*1#', 'tenant_id' => $other->id]);
    UssdChannel::factory()->create(['service_code' => '*928*1#', 'tenant_id' => null]);

    $this->post(route('ussd-settings.codes.store'), codeDetails(['service_code' => '*928*1#']))->assertSessionHasNoErrors();
    $this->post(route('ussd-settings.codes.store'), codeDetails(['service_code' => '*928*1#']))->assertSessionHasErrors('service_code');
});

test('replacing the url stops the old one at once', function () {
    $code = UssdChannel::factory()->create(['tenant_id' => $this->tenant->id, 'token_hash' => UssdChannel::hashToken('old')]);

    $this->post(route('ussd-settings.codes.url', $code))->assertRedirect(route('ussd-settings.edit'));
    $token = shownToken();

    $this->postJson('/api/ussd/arkesel/old')->assertNotFound();
    expect($this->postJson("/api/ussd/arkesel/{$token}")->status())->not->toBe(404);
});

test('shared codes and other tenants\' codes cannot be seen or changed', function () {
    $other = new Tenant(['id' => 'ussd-' . Str::lower(Str::random(10)), 'name' => 'Beta']);
    $other->saveQuietly();
    $shared = UssdChannel::factory()->create(['service_code' => '*928*2#']);
    $theirs = UssdChannel::factory()->create(['tenant_id' => $other->id]);

    $this->get(route('ussd-settings.edit'))->assertInertia(fn(Assert $page) => $page->where('codes', [])->where('sharedCodes', [])->etc());

    foreach ([$shared, $theirs] as $code) {
        $this->put(route('ussd-settings.codes.update', $code), codeDetails())->assertNotFound();
        $this->post(route('ussd-settings.codes.url', $code))->assertNotFound();
    }
    expect($shared->refresh()->name)->toBe('Main code')->and($shared->service_code)->toBe('*928*2#');

    Feature::for($this->tenant)->activate(UssdSharedCodes::class);
    $this->get(route('ussd-settings.edit'))->assertInertia(fn(Assert $page) => $page->where('codes', [])->where('sharedCodes.0.serviceCode', '*928*2#')->etc());
});

test('the page needs the flag and the permission', function () {
    $this->role->revokePermissionTo(PermissionKey::ManageUssd->value);
    $this->get(route('ussd-settings.edit'))->assertForbidden();
    $this->put(route('ussd-settings.update'), ['maximum_amount' => 5])->assertForbidden();
    $this->post(route('ussd-settings.codes.store'), codeDetails())->assertForbidden();

    $this->role->givePermissionTo(PermissionKey::ManageUssd->value);
    Feature::for($this->tenant)->deactivate(Ussd::class);
    $this->get(route('ussd-settings.edit'))->assertNotFound();
    $this->post(route('ussd-settings.codes.store'), codeDetails())->assertNotFound();
    expect(UssdChannel::query()->where('tenant_id', $this->tenant->id)->exists())->toBeFalse();
});

test('without the own-codes add-on no code can be added, and the page says so', function () {
    Feature::for($this->tenant)->deactivate(UssdOwnCodes::class);

    $this->get(route('ussd-settings.edit'))->assertInertia(fn(Assert $page) => $page->where('ownCodesIncluded', false)->etc());
    $this->post(route('ussd-settings.codes.store'), codeDetails())->assertForbidden();

    expect(UssdChannel::query()->where('tenant_id', $this->tenant->id)->exists())->toBeFalse();
});

test('the maximum amount is set and cleared', function () {
    $settings = app(SettingsService::class);
    expect($settings->getUssdMaximumAmount())->toBeNull();

    $this->put(route('ussd-settings.update'), ['maximum_amount' => '500.5'])->assertSessionHasNoErrors();
    expect($settings->getUssdMaximumAmount())->toBe('500.50');

    $this->put(route('ussd-settings.update'), ['maximum_amount' => '0'])->assertSessionHasErrors('maximum_amount');
    $this->put(route('ussd-settings.update'), ['maximum_amount' => ''])->assertSessionHasNoErrors();
    expect($settings->getUssdMaximumAmount())->toBeNull();
});

test('usage counts the tenant\'s own codes by month', function () {
    $this->travelTo('2026-12-15 12:00:00');
    $code = UssdChannel::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Main', 'service_code' => '*928*3#']);
    $shared = UssdChannel::factory()->create();
    $log = fn(UssdChannel $channel, string $at) => UssdSessionLog::factory()->create(['ussd_channel_id' => $channel->id, 'tenant_id' => $this->tenant->id, 'started_at' => $at]);
    $log($code, '2026-12-01 00:00:00');
    $log($code, '2026-12-14 10:00:00');
    $log($code, '2026-11-30 23:59:59');
    $log($code, '2026-07-01 00:00:00');
    $log($code, '2026-06-30 23:59:59');
    $log($shared, '2026-12-14 10:00:00');

    $this->get(route('ussd-settings.edit'))->assertInertia(fn(Assert $page) => $page
        ->where('usage.months', ['Dec 2026', 'Nov 2026', 'Oct 2026', 'Sep 2026', 'Aug 2026', 'Jul 2026'])
        ->where('usage.byCode', [['label' => 'Main (*928*3#)', 'sessions' => [2, 1, 0, 0, 0, 1]]])
        ->where('usage.byTenant', [])
        ->etc());
});
