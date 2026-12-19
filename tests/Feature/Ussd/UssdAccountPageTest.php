<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);

use App\Enums\UssdSetupProblem;
use App\Features\Ussd;
use App\Features\UssdOwnCodes;
use App\Features\UssdSharedCodes;
use App\Models\Landlord\PhoneAccount;
use App\Models\Landlord\UssdChannel;
use App\Models\Tenant;
use App\Models\Tenant\Staff;
use App\Notifications\PhoneAccountNotification;
use App\Services\PhoneAccountService;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Pennant\Feature;

beforeEach(function () {
    Notification::fake();
    Feature::for($this->tenant)->activate(Ussd::class);
    Feature::for($this->tenant)->activate(UssdOwnCodes::class);
    $this->channel = UssdChannel::factory()->create(['tenant_id' => $this->tenant->id, 'service_code' => '*928*700#']);
    $this->staff = Staff::factory()->create(['user_id' => $this->user->id, 'branch_id' => $this->branch->id, 'phone' => '+233244123456']);
    $this->actingAs($this->user);
});

test('someone sets a pin, sees the code, and the page shows ussd on once it is dialled', function () {
    $this->get(route('ussd.show'))->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Account/Ussd')
        ->where('status', 'off')->where('problem', null)->where('phone', '+233244123456')
        ->where('codes.0.serviceCode', '*928*700#')->where('activationCode', null));

    $this->post(route('ussd.store'), ['pin' => '7391', 'pin_confirmation' => '7391'])->assertRedirect(route('ussd.show'));

    $code = null;
    $this->get(route('ussd.show'))->assertInertia(function (Assert $page) use (&$code) {
        $page->where('status', 'pending')->whereNot('activationExpiresAt', null);
        $code = $page->toArray()['props']['activationCode'];
    });
    expect($code)->toMatch('/^\d{6}$/');

    // Refreshing still shows it.
    $this->get(route('ussd.show'))->assertInertia(fn(Assert $page) => $page->where('activationCode', $code));

    $accounts = app(PhoneAccountService::class);
    $accounts->activate($accounts->awaitingActivation('+233244123456'), $code);

    $this->get(route('ussd.show'))->assertInertia(fn(Assert $page) => $page->where('status', 'active')->where('activationCode', null));
});

test('the code is not shown in another session', function () {
    PhoneAccount::factory()->awaitingActivation()->create(['tenant_id' => $this->tenant->id, 'user_id' => $this->user->id, 'phone' => '+233244123456']);

    $this->get(route('ussd.show'))->assertInertia(fn(Assert $page) => $page->where('status', 'pending')->where('activationCode', null));
});

test('the end of their own number is refused as a pin', function () {
    $this->staff->update(['phone' => '+233244127391']);

    $this->post(route('ussd.store'), ['pin' => '7391', 'pin_confirmation' => '7391'])->assertSessionHasErrors('pin');
    $this->post(route('ussd.store'), ['pin' => '7319', 'pin_confirmation' => '7319'])->assertSessionHasNoErrors();
});

test('weak or mismatched pins are refused and never kept in the session', function (string $pin, string $confirmation) {
    $this->from(route('ussd.show'))->post(route('ussd.store'), ['pin' => $pin, 'pin_confirmation' => $confirmation])
        ->assertRedirect(route('ussd.show'))
        ->assertSessionHasErrors('pin');

    expect(PhoneAccount::query()->count())->toBe(0)
        ->and(session()->getOldInput())->not->toHaveKeys(['pin', 'pin_confirmation']);
})->with([
    'repeated' => ['0000', '0000'],
    'a repeated pair' => ['1212', '1212'],
    'down the keypad' => ['2580', '2580'],
    'in order' => ['1234', '1234'],
    'in order to zero' => ['7890', '7890'],
    'backwards' => ['4321', '4321'],
    'too short' => ['258', '258'],
    'too long' => ['25801', '25801'],
    'not digits' => ['25a0', '25a0'],
    'empty' => ['', ''],
    'not the same' => ['7391', '7392'],
]);

test('it says what has to be corrected first, and refuses a pin until then', function (Closure $change, UssdSetupProblem $problem) {
    $change($this->staff, $this->channel);
    $this->user->unsetRelation('staffProfile');

    $this->get(route('ussd.show'))->assertOk()->assertInertia(fn(Assert $page) => $page->where('problem', $problem->message()));
    $this->post(route('ussd.store'), ['pin' => '7391', 'pin_confirmation' => '7391'])->assertSessionHasErrors(['pin' => $problem->message()]);

    expect(PhoneAccount::query()->count())->toBe(0);
})->with([
    'no staff record' => [fn(Staff $staff) => $staff->delete(), UssdSetupProblem::NoStaffRecord],
    'no branch' => [fn(Staff $staff) => $staff->update(['branch_id' => null]), UssdSetupProblem::NoBranch],
    'no phone' => [fn(Staff $staff) => $staff->update(['phone' => null]), UssdSetupProblem::NoPhone],
    'foreign number' => [fn(Staff $staff) => $staff->update(['phone' => '+2348012345678']), UssdSetupProblem::NotGhanaNumber],
    'malformed number' => [fn(Staff $staff) => $staff->update(['phone' => '244123456']), UssdSetupProblem::NotGhanaNumber],
    'number on two records' => [fn(Staff $staff) => Staff::factory()->create(['phone' => $staff->phone]), UssdSetupProblem::SharedNumber],
    'no active code' => [fn(Staff $staff, UssdChannel $channel) => $channel->update(['is_active' => false]), UssdSetupProblem::NoCodes],
]);

test('shared codes are shown only to organisations allowed to use them, and never another organisation\'s', function () {
    $other = new Tenant(['id' => 'ussd-other-' . uniqid(), 'name' => 'Other']);
    $other->saveQuietly();
    UssdChannel::factory()->create(['tenant_id' => $other->id, 'service_code' => '*928*701#']);
    UssdChannel::factory()->create(['service_code' => '*928*702#']);
    UssdChannel::factory()->inactive()->create(['service_code' => '*928*703#']);

    $this->get(route('ussd.show'))->assertInertia(fn(Assert $page) => $page->has('codes', 1)->where('codes.0.serviceCode', '*928*700#'));

    Feature::for($this->tenant)->activate(UssdSharedCodes::class);

    $this->get(route('ussd.show'))->assertInertia(fn(Assert $page) => $page->has('codes', 2)
        ->where('codes.0.serviceCode', '*928*700#')->where('codes.1.serviceCode', '*928*702#'));
});

test('turning it off removes the account and tells the person', function () {
    PhoneAccount::factory()->create(['tenant_id' => $this->tenant->id, 'user_id' => $this->user->id, 'phone' => '+233244123456']);

    $this->delete(route('ussd.destroy'))->assertRedirect(route('ussd.show'));

    expect(PhoneAccount::query()->count())->toBe(0);
    Notification::assertSentToTimes($this->user, PhoneAccountNotification::class, 1);
});

test('a sys-admin acting as the user cannot use the page', function () {
    $this->withSession(['impersonated' => true]);

    $this->get(route('ussd.show'))->assertForbidden();
    $this->post(route('ussd.store'), ['pin' => '7391', 'pin_confirmation' => '7391'])->assertForbidden();
    $this->delete(route('ussd.destroy'))->assertForbidden();
});

test('the page does not exist while ussd is off for the organisation', function () {
    Feature::for($this->tenant)->deactivate(Ussd::class);

    $this->get(route('ussd.show'))->assertNotFound();
    $this->post(route('ussd.store'), ['pin' => '7391', 'pin_confirmation' => '7391'])->assertNotFound();
});

test('submitted forms are left out of error reports', function () {
    expect(config('sentry.max_request_body_size'))->toBe('none');
});
