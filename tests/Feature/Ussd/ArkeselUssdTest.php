<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);

use App\Enums\Tenant\UserStatus;
use App\Enums\UssdSessionOutcome;
use App\Features\Ussd;
use App\Features\UssdOwnCodes;
use App\Features\UssdSharedCodes;
use App\Models\Landlord\PhoneAccount;
use App\Models\Landlord\UssdChannel;
use App\Models\Landlord\UssdSessionLog;
use App\Models\Tenant;
use App\Models\Tenant\Staff;
use App\Services\PhoneAccountService;
use App\Services\Ussd\UssdDirectory;
use App\Support\SentryScrubber;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Laravel\Pennant\Feature;
use Sentry\Event;

const DIAL_PHONE = '+233244123456';

beforeEach(function () {
    Notification::fake();
    Cache::flush();
    Feature::for($this->tenant)->activate(Ussd::class);
    Feature::for($this->tenant)->activate(UssdOwnCodes::class);
    $this->tenant->setAttribute('name', 'Acme Ltd');
    $this->tenant->saveQuietly();

    $this->staff = Staff::factory()->create(['user_id' => $this->user->id, 'branch_id' => $this->branch->id, 'phone' => DIAL_PHONE]);
});

/** @param array<string, mixed> $attributes */
function ussdCode(string $token, string|null $tenantId, array $attributes = []): UssdChannel
{
    return UssdChannel::factory()->create([
        'tenant_id' => $tenantId,
        'token_hash' => UssdChannel::hashToken($token),
        'provider_user_id' => 'USSD_TEST',
        ...$attributes,
    ]);
}

/** @param array<string, mixed> $overrides */
function dial(string $token, string $text = '', array $overrides = []): Illuminate\Testing\TestResponse
{
    return test()->postJson("/api/ussd/arkesel/{$token}", [
        'sessionID' => 'session-1',
        'userID' => 'USSD_TEST',
        'newSession' => $text === '',
        'msisdn' => '233244123456',
        'userData' => $text === '' ? '*928*1#' : $text,
        'network' => 'MTN',
        ...$overrides,
    ]);
}

function ussdAccount(Tests\TenantAppTestCase $test): PhoneAccount
{
    return PhoneAccount::factory()->create(['tenant_id' => $test->tenant->id, 'user_id' => $test->user->id, 'phone' => DIAL_PHONE]);
}

/** An organisation that exists only in the central database. */
function ussdTenant(string $name): Tenant
{
    $tenant = new Tenant(['id' => 'ussd-' . Str::lower(Str::random(10)), 'name' => $name]);
    $tenant->saveQuietly();

    return $tenant;
}

/** Treats the organisations without a database as reachable, so menus of several can be tried. */
function pretendUsersExist(Tests\TenantAppTestCase $test): void
{
    $accounts = Mockery::mock(PhoneAccountService::class, [app(App\Services\UssdChannelService::class)])->makePartial();
    $accounts->shouldReceive('currentUser')->andReturn($test->user);
    app()->instance(PhoneAccountService::class, $accounts);
}

test('a caller activates their phone, dials again and enters their pin', function () {
    ussdCode('own', $this->tenant->id);
    $code = app(PhoneAccountService::class)->startActivation($this->user, '2580');

    dial('own')->assertOk()->assertExactJson([
        'sessionID' => 'session-1', 'userID' => 'USSD_TEST', 'msisdn' => '233244123456',
        'message' => 'Enter your activation code', 'continueSession' => true,
    ]);
    dial('own', $code)->assertJson(['message' => "USSD is now active for Acme Ltd.\nDial again to start.", 'continueSession' => false]);

    dial('own', '', ['sessionID' => 'session-2'])->assertJson(['message' => "Acme Ltd\nEnter your PIN", 'continueSession' => true]);
    dial('own', '2580', ['sessionID' => 'session-2'])->assertJson(['message' => "1. Request advance\n2. My requests\n3. My retirements", 'continueSession' => true]);
});

test('wrong activation codes use up the attempts, slips do not', function () {
    ussdCode('own', $this->tenant->id);
    $account = PhoneAccount::factory()->awaitingActivation('482913')->create(['tenant_id' => $this->tenant->id, 'user_id' => $this->user->id, 'phone' => DIAL_PHONE]);

    dial('own');
    dial('own', '48291')->assertJson(['message' => "The code has 6 digits.\nEnter your activation code"]);
    expect($account->refresh()->activation_attempts)->toBe(0);

    foreach (range(1, 4) as $ignored) {
        dial('own', '000000')->assertJson(['message' => "Wrong code.\nEnter your activation code", 'continueSession' => true]);
    }
    dial('own', '000000')->assertJson(['message' => __('ussd.dial.activation_void'), 'continueSession' => false]);
    expect($account->refresh()->isActivated())->toBeFalse();
});

test('five wrong pins lock the account, across redials and two codes of the same organisation', function () {
    ussdCode('one', $this->tenant->id);
    ussdCode('two', $this->tenant->id);
    $account = ussdAccount($this);

    dial('one');
    dial('one', '12')->assertJson(['message' => "The PIN has 4 digits.\nAcme Ltd\nEnter your PIN"]);
    dial('one', '1111')->assertJson(['message' => "Wrong PIN. 4 tries left.\nAcme Ltd\nEnter your PIN"]);
    dial('one', '1111');
    dial('one', '1111');

    dial('two');
    dial('two', '1111')->assertJson(['message' => "Wrong PIN. 1 try left.\nAcme Ltd\nEnter your PIN"]);
    dial('two', '1111')->assertJson(['message' => __('ussd.dial.locked'), 'continueSession' => false]);

    dial('one', '', ['sessionID' => 'session-3'])->assertJson(['message' => __('ussd.dial.locked'), 'continueSession' => false]);
    expect($account->refresh()->isLocked())->toBeTrue()
        ->and(UssdSessionLog::query()->orderByDesc('id')->first()->outcome)->toBe(UssdSessionOutcome::Locked);
});

test('a caller who cannot use the code gets the same message whatever the reason', function (Closure $change) {
    ussdCode('own', $this->tenant->id);
    ussdAccount($this);
    $change($this);

    dial('own')->assertOk()->assertJson(['message' => 'This number is not registered for USSD.', 'continueSession' => false]);
    expect(UssdSessionLog::query()->sole()->outcome)->toBe(UssdSessionOutcome::NotRegistered);
})->with([
    'no account' => [fn() => PhoneAccount::query()->delete()],
    'ussd off' => [fn($test) => Feature::for($test->tenant)->deactivate(Ussd::class)],
    'organisation suspended' => [fn($test) => PhoneAccount::query()->sole()->tenant->forceFill(['is_suspended' => true])->saveQuietly()],
    'organisation in maintenance' => [fn($test) => PhoneAccount::query()->sole()->tenant->forceFill(['maintenance_mode' => true])->saveQuietly()],
    'user suspended' => [fn($test) => $test->user->update(['status' => UserStatus::Suspended])],
    'number changed' => [fn($test) => $test->staff->update(['phone' => '+233244000001'])],
    'active only in another organisation' => [fn() => PhoneAccount::query()->update(['tenant_id' => ussdTenant('Beta')->id])],
]);

test('someone suspended during the session is stopped at the pin', function () {
    ussdCode('own', $this->tenant->id);
    ussdAccount($this);

    dial('own')->assertJson(['continueSession' => true]);
    $this->user->update(['status' => UserStatus::Suspended]);

    dial('own', '2580')->assertJson(['message' => 'This number is not registered for USSD.', 'continueSession' => false]);
});

test('an organisation\'s own code needs the own-codes add-on', function () {
    Feature::for($this->tenant)->deactivate(UssdOwnCodes::class);
    ussdCode('own', $this->tenant->id);
    ussdAccount($this);

    dial('own')->assertJson(['message' => 'This number is not registered for USSD.']);
});

test('an organisation\'s own code never reaches another organisation', function () {
    $other = ussdTenant('Beta');
    Feature::for($other)->activate(Ussd::class);
    Feature::for($other)->activate(UssdOwnCodes::class);
    ussdCode('beta', $other->id);
    ussdAccount($this);

    dial('beta')->assertJson(['message' => 'This number is not registered for USSD.']);
});

test('a shared code needs its own flag, and goes straight to the pin for one organisation', function () {
    ussdCode('shared', null);
    ussdAccount($this);

    dial('shared')->assertJson(['message' => 'This number is not registered for USSD.']);
    expect(UssdSessionLog::query()->sole()->tenant_id)->toBeNull();

    Feature::for($this->tenant)->activate(UssdSharedCodes::class);

    dial('shared', '', ['sessionID' => 'session-2'])->assertJson(['message' => "Acme Ltd\nEnter your PIN"]);
    expect(UssdSessionLog::query()->orderByDesc('id')->first()->tenant_id)->toBe($this->tenant->id);
});

test('a shared code asks which organisation, over two screens when there are more than five', function () {
    pretendUsersExist($this);
    ussdCode('shared', null);
    Feature::for($this->tenant)->activate(UssdSharedCodes::class);
    $account = ussdAccount($this);

    foreach (['Beta', 'Cedar', 'Delta Very Long Organisation Name', 'Echo', 'Foxtrot', 'Golf'] as $name) {
        $tenant = ussdTenant($name);
        Feature::for($tenant)->activate(Ussd::class);
        Feature::for($tenant)->activate(UssdSharedCodes::class);
        PhoneAccount::factory()->create(['tenant_id' => $tenant->id, 'phone' => DIAL_PHONE]);
    }
    // Without the flag it isn't listed.
    PhoneAccount::factory()->create(['tenant_id' => ussdTenant('Hidden')->id, 'phone' => DIAL_PHONE]);

    $first = "Choose organization\n1. Acme Ltd\n2. Beta\n3. Cedar\n4. Delta Very Long Orga\n5. Echo\n6. More";
    dial('shared')->assertJson(['message' => $first]);
    dial('shared', '9')->assertJson(['message' => $first]);
    dial('shared', '6')->assertJson(['message' => "Choose organization\n1. Foxtrot\n2. Golf\n0. Back"]);
    dial('shared', '0')->assertJson(['message' => $first]);
    dial('shared', '6');
    dial('shared', '2')->assertJson(['message' => "Golf\nEnter your PIN"]);
    dial('shared', '1111')->assertJson(['message' => "Wrong PIN. 4 tries left.\nGolf\nEnter your PIN"]);

    expect($account->refresh()->failed_pin_attempts)->toBe(0);
});

test('someone active in one organisation can activate another on a shared code, or skip it', function () {
    pretendUsersExist($this);
    ussdCode('shared', null);
    Feature::for($this->tenant)->activate(UssdSharedCodes::class);
    $other = ussdTenant('Beta');
    Feature::for($other)->activate(Ussd::class);
    Feature::for($other)->activate(UssdSharedCodes::class);
    ussdAccount($this);
    PhoneAccount::factory()->awaitingActivation('482913')->create(['tenant_id' => $other->id, 'phone' => DIAL_PHONE]);

    dial('shared')->assertJson(['message' => "Enter your activation code\n0. Skip"]);
    dial('shared', '0')->assertJson(['message' => "Acme Ltd\nEnter your PIN"]);
});

test('a code with no user id saved takes any, as the simulator makes up one for each session', function () {
    ussdCode('simulated', $this->tenant->id, ['provider_user_id' => null]);
    ussdAccount($this);

    // As Arkesel's simulator sent it on 2026-12-15, with the ids and number changed.
    $request = ['sessionID' => '6fa7ea88-0b3a-4c55-8924-07669cf29900', 'userID' => 'LUAECBSAAA', 'newSession' => true, 'msisdn' => '233244123456', 'userData' => '*928*123#', 'network' => 'MTN'];

    $this->postJson('/api/ussd/arkesel/simulated', $request)
        ->assertOk()
        ->assertJson(['sessionID' => $request['sessionID'], 'userID' => 'LUAECBSAAA', 'msisdn' => '233244123456', 'continueSession' => true]);
    $this->postJson('/api/ussd/arkesel/simulated', [...$request, 'userID' => null])->assertUnprocessable();
});

test('requests that cannot be trusted are refused', function () {
    ussdCode('own', $this->tenant->id);
    ussdCode('off', $this->tenant->id, ['is_active' => false]);

    dial('unknown')->assertNotFound();
    dial('off')->assertNotFound();
    dial('own', '', ['userID' => 'SOMEONE_ELSE'])->assertForbidden();
    expect(UssdSessionLog::query()->count())->toBe(0);
});

test('only the code\'s own addresses may call it, and the last one refused is kept', function () {
    $channel = ussdCode('own', $this->tenant->id, ['allowed_ips' => ['203.0.113.7', '198.51.100.0/24', '2001:db8::/32']]);

    foreach (['203.0.113.7' => 200, '198.51.100.20' => 200, '2001:db8::5' => 200, '203.0.113.8' => 403, '2001:db9::5' => 403] as $ip => $status) {
        $this->withServerVariables(['REMOTE_ADDR' => $ip])->postJson('/api/ussd/arkesel/own', [
            'sessionID' => $ip, 'userID' => 'USSD_TEST', 'newSession' => true, 'msisdn' => '233244123456', 'userData' => '*1#',
        ])->assertStatus($status);
    }

    $this->withHeader('X-Forwarded-For', '203.0.113.7')->withServerVariables(['REMOTE_ADDR' => '192.0.2.1']);
    dial('own')->assertForbidden();
    expect($channel->refresh()->last_refused_ip)->toBe('192.0.2.1')->and($channel->last_refused_at)->not->toBeNull();
});

test('a malformed request names the bad fields without repeating what was typed', function () {
    ussdCode('own', $this->tenant->id);

    dial('own', '', ['msisdn' => 'abc', 'sessionID' => ['x'], 'userData' => str_repeat('7', 300)])
        ->assertStatus(422)->assertExactJson(['errors' => ['sessionID', 'msisdn', 'userData']]);
});

test('numbers sent as json numbers and flags sent as words are understood', function () {
    ussdCode('own', $this->tenant->id);
    ussdAccount($this);

    dial('own', '', ['msisdn' => 233244123456, 'sessionID' => 2005, 'newSession' => 'true'])->assertJson(['continueSession' => true]);
    dial('own', '', ['msisdn' => 233244123456, 'sessionID' => 2005, 'newSession' => 'false', 'userData' => 2580])->assertJson(['message' => "1. Request advance\n2. My requests\n3. My retirements"]);
});

test('a call sent again repeats the answer instead of acting twice', function () {
    ussdCode('own', $this->tenant->id);
    $account = ussdAccount($this);

    $asked = dial('own')->json('message');
    dial('own')->assertJson(['message' => $asked, 'continueSession' => true]);
    $done = dial('own', '2580')->json('message');
    dial('own', '2580')->assertJson(['message' => $done, 'continueSession' => true]);

    expect(UssdSessionLog::query()->count())->toBe(1)->and($account->refresh()->failed_pin_attempts)->toBe(0);
});

test('an unknown or timed-out session, or one continued from another number, has ended', function () {
    ussdCode('own', $this->tenant->id);
    ussdAccount($this);
    $ended = ['message' => __('ussd.dial.expired'), 'continueSession' => false];

    dial('own', '2580')->assertJson($ended);

    dial('own');
    dial('own', '2580', ['msisdn' => '233244999999'])->assertJson($ended);

    $this->travel(181)->seconds();
    dial('own', '2580')->assertJson($ended);
});

test('two codes can use the same session id without mixing', function () {
    ussdCode('own', $this->tenant->id);
    ussdCode('other', ussdTenant('Beta')->id);
    ussdAccount($this);

    dial('own')->assertJson(['continueSession' => true]);
    dial('other', '2580')->assertJson(['message' => __('ussd.dial.expired')]);
});

test('too many calls for one number are turned away', function () {
    ussdCode('own', $this->tenant->id);

    foreach (range(1, 60) as $i) {
        dial('own', '', ['sessionID' => "s{$i}"]);
    }

    dial('own', '', ['sessionID' => 'last'])->assertJson(['message' => __('ussd.dial.too_many'), 'continueSession' => false]);

    // A tenant could fake the calls on its own code, so they don't count on anyone else's.
    ussdCode('other', ussdTenant('Beta')->id);
    dial('other')->assertJson(['message' => __('ussd.dial.not_registered')]);
});

test('a failure ends the call with a sentence, not an error page', function () {
    ussdCode('own', $this->tenant->id);
    $this->mock(UssdDirectory::class)->shouldReceive('awaitingActivation')->andThrow(new RuntimeException('down'));

    dial('own')->assertOk()->assertJson(['message' => __('ussd.dial.error'), 'continueSession' => false]);
});

test('the usage log keeps no number or input, and unfinished sessions are marked dropped', function () {
    ussdCode('own', $this->tenant->id);
    ussdAccount($this);
    dial('own');

    $log = UssdSessionLog::query()->sole();
    expect($log->outcome)->toBeNull()
        ->and($log->tenant_id)->toBe($this->tenant->id)
        ->and(json_encode($log->toArray()))->not->toContain('244123456');

    expect(UssdSessionLog::markDropped())->toBe(0);
    $this->travel(181)->seconds();
    expect(UssdSessionLog::markDropped())->toBe(1)->and($log->refresh()->outcome)->toBe(UssdSessionOutcome::Dropped);
});

test('the session kept between calls never holds the pin or the code', function () {
    $channel = ussdCode('own', $this->tenant->id);
    ussdAccount($this);
    dial('own');
    dial('own', '1111');

    $stored = Cache::get(App\Services\Ussd\UssdSession::keyFor($channel, 'session-1'));
    expect($stored)->toBeArray()->and(json_encode($stored))->not->toContain('1111');
});

test('the callback token is taken out of error reports', function () {
    $event = Event::createEvent();
    $event->setRequest(['url' => 'https://flow.example/api/ussd/arkesel/s3cret?x=1']);
    $event->setContext('trace', ['data' => ['url' => '/api/ussd/arkesel/s3cret']]);

    SentryScrubber::scrub($event);

    expect($event->getRequest()['url'])->toBe('https://flow.example/api/ussd/arkesel/[Filtered]?x=1')
        ->and($event->getContexts()['trace']['data']['url'])->toBe('/api/ussd/arkesel/[Filtered]')
        ->and(config('sentry.before_send'))->toBeCallable();
});

test('every fixed screen fits in 160 characters in both languages', function (string $locale) {
    foreach (Arr::dot(trans('ussd.dial', locale: $locale)) as $text) {
        // A caller sees the singular or the plural, never both.
        foreach (explode('|', $text) as $form) {
            expect(mb_strlen($form))->toBeLessThan(110);
        }
    }
})->with(['en', 'fr']);

test('the simulator dials a test code and shows the replies', function () {
    Http::fakeSequence()
        ->push(['message' => "Acme Ltd\nEnter your PIN", 'continueSession' => true])
        ->push(['message' => 'Done', 'continueSession' => false]);

    $this->artisan('ussd:simulate', ['phone' => DIAL_PHONE, '--tenant' => $this->tenant->id])
        ->expectsQuestion('Reply', '2580')
        ->expectsOutputToContain('Done')
        ->assertSuccessful();

    $channel = UssdChannel::query()->where('service_code', '*000#')->sole();
    expect($channel->tenant_id)->toBe($this->tenant->id);
    Http::assertSentCount(2);
    Http::assertSent(fn($request) => UssdChannel::hashToken(basename($request->url())) === $channel->token_hash
        && $request['newSession'] === false && $request['userData'] === '2580' && $request['msisdn'] === '233244123456');
});

test('the simulator does not run in production', function () {
    app()->detectEnvironment(fn() => 'production');

    $this->artisan('ussd:simulate', ['phone' => DIAL_PHONE])->assertFailed();
    expect(UssdChannel::query()->count())->toBe(0);
});
