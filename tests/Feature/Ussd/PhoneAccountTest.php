<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);

use App\Enums\PhoneAccountEvent;
use App\Enums\PhoneAccountStatus;
use App\Enums\Tenant\UserStatus;
use App\Features\Ussd;
use App\Features\UssdOwnCodes;
use App\Models\Landlord\PhoneAccount;
use App\Models\Landlord\UssdChannel;
use App\Models\Tenant;
use App\Models\Tenant\Staff;
use App\Models\Tenant\User;
use App\Notifications\PhoneAccountNotification;
use App\Services\NewTenantSetupService;
use App\Services\PhoneAccountService;
use App\Services\StaffService;
use App\Services\TenantResetService;
use App\Services\UserService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Laravel\Pennant\Feature;
use Spatie\Activitylog\Models\Activity;

const USSD_PHONE = '+233244123456';

beforeEach(function () {
    Notification::fake();
    Feature::for($this->tenant)->activate(Ussd::class);
    Feature::for($this->tenant)->activate(UssdOwnCodes::class);
    UssdChannel::factory()->create(['tenant_id' => $this->tenant->id]);

    $this->staff = Staff::factory()->create(['user_id' => $this->user->id, 'branch_id' => $this->branch->id, 'phone' => USSD_PHONE]);
    $this->accounts = app(PhoneAccountService::class);
});

/** An activated account for the signed-in test user, with the PIN 2580. */
function activatedAccount(Tests\TenantAppTestCase $test): PhoneAccount
{
    return PhoneAccount::factory()->create(['tenant_id' => $test->tenant->id, 'user_id' => $test->user->id, 'phone' => USSD_PHONE]);
}

/** A second organisation, with a row in the central database only. */
function otherUssdTenant(): Tenant
{
    $tenant = new Tenant(['id' => 'ussd-other-' . uniqid(), 'name' => 'Other']);
    $tenant->saveQuietly();

    return $tenant;
}

test('the right code activates the phone, and the person is told', function () {
    $code = $this->accounts->startActivation($this->user, '2580');
    expect($code)->toMatch('/^\d{6}$/');

    $account = $this->accounts->activate($this->accounts->awaitingActivation(USSD_PHONE), $code);

    expect($account?->isActivated())->toBeTrue()
        ->and($account->activation_code)->toBeNull()
        ->and($this->accounts->status($account))->toBe(PhoneAccountStatus::Active);
    Notification::assertSentTo($this->user, fn(PhoneAccountNotification $sent) => $sent->event === PhoneAccountEvent::Activated);
    expect(Activity::query()->where('event', 'ussd.activated')->where('subject_id', $this->user->id)->exists())->toBeTrue();
});

test('neither the pin nor the code is stored readably', function () {
    $code = $this->accounts->startActivation($this->user, '2580');
    $row = DB::connection((new PhoneAccount())->getConnectionName())->table('phone_accounts')->where('user_id', $this->user->id)->first();

    expect($row->pin)->not->toContain('2580')->not->toStartWith('$2y$')
        ->and($row->activation_code)->not->toContain($code)
        ->and(PhoneAccount::query()->sole()->toArray())->not->toHaveKeys(['pin', 'activation_code']);
});

test('a code works once, and not from another phone', function () {
    $code = $this->accounts->startActivation($this->user, '2580');
    $waiting = $this->accounts->awaitingActivation(USSD_PHONE);

    expect($this->accounts->awaitingActivation('+233244999999'))->toBeEmpty()
        ->and($this->accounts->activate($waiting, $code))->not->toBeNull()
        ->and($this->accounts->activate($waiting, $code))->toBeNull();
});

test('an expired code is refused', function () {
    $code = $this->accounts->startActivation($this->user, '2580');
    $waiting = $this->accounts->awaitingActivation(USSD_PHONE);
    $this->travel(11)->minutes();

    expect($this->accounts->activate($waiting, $code))->toBeNull()
        ->and($this->accounts->awaitingActivation(USSD_PHONE))->toBeEmpty()
        ->and($this->accounts->status($this->accounts->accountOf($this->user)))->toBe(PhoneAccountStatus::Expired);
});

test('five wrong codes void the activation, even for a session that started earlier', function () {
    PhoneAccount::factory()->awaitingActivation('482913')->create(['tenant_id' => $this->tenant->id, 'user_id' => $this->user->id, 'phone' => USSD_PHONE]);
    $waiting = $this->accounts->awaitingActivation(USSD_PHONE);

    foreach (range(1, 5) as $ignored) {
        expect($this->accounts->activate($waiting, '000000'))->toBeNull();
    }

    expect($this->accounts->activate($waiting, '482913'))->toBeNull()
        ->and($this->accounts->awaitingActivation(USSD_PHONE))->toBeEmpty();
});

test('a wrong code counts against every organisation waiting for the number, a right one only activates its own', function () {
    PhoneAccount::factory()->awaitingActivation('482913')->create(['tenant_id' => $this->tenant->id, 'user_id' => $this->user->id, 'phone' => USSD_PHONE]);
    $other = PhoneAccount::factory()->awaitingActivation('111222')->create(['tenant_id' => otherUssdTenant()->id, 'phone' => USSD_PHONE]);

    $this->accounts->activate($this->accounts->awaitingActivation(USSD_PHONE), '000000');
    expect(PhoneAccount::query()->pluck('activation_attempts')->all())->toBe([1, 1]);

    $activated = $this->accounts->activate($this->accounts->awaitingActivation(USSD_PHONE), '482913');

    expect($activated?->tenant_id)->toBe($this->tenant->id)
        ->and($other->refresh()->isActivated())->toBeFalse()
        ->and($other->activation_attempts)->toBe(1);
});

test('a code does not activate a suspended user', function () {
    $code = $this->accounts->startActivation($this->user, '2580');
    $this->user->update(['status' => UserStatus::Suspended]);

    expect($this->accounts->activate($this->accounts->awaitingActivation(USSD_PHONE), $code))->toBeNull();
});

test('the fifth wrong pin in a row locks the account, and then the right pin is refused too', function () {
    $account = activatedAccount($this);

    foreach (range(1, 4) as $ignored) {
        expect($this->accounts->verifyPin($account, '1111'))->toBeFalse();
    }
    expect($account->refresh()->isLocked())->toBeFalse();
    Notification::assertNothingSent();

    // A copy loaded before the lock, as another session would have.
    $parallel = PhoneAccount::query()->findOrFail($account->id);
    expect($this->accounts->verifyPin($account, '1111'))->toBeFalse()
        ->and($this->accounts->verifyPin($parallel, '2580'))->toBeFalse()
        ->and($account->refresh()->locked_at)->not->toBeNull()
        ->and($this->accounts->status($account))->toBe(PhoneAccountStatus::Locked);

    Notification::assertSentToTimes($this->user, PhoneAccountNotification::class, 1);
    expect(Activity::query()->where('event', 'ussd.locked')->count())->toBe(1);
});

test('the right pin resets the count', function () {
    $account = activatedAccount($this);
    $this->accounts->verifyPin($account, '1111');

    expect($this->accounts->verifyPin($account, '2580'))->toBeTrue()
        ->and($account->refresh()->failed_pin_attempts)->toBe(0);
});

test('wrong pins in one organisation do not count in another', function () {
    $account = activatedAccount($this);
    $other = PhoneAccount::factory()->create(['tenant_id' => otherUssdTenant()->id, 'phone' => USSD_PHONE]);

    foreach (range(1, 5) as $ignored) {
        $this->accounts->verifyPin($account, '1111');
    }

    expect($account->refresh()->isLocked())->toBeTrue()
        ->and($other->refresh()->failed_pin_attempts)->toBe(0);
});

test('a pin does not work before the phone is activated', function () {
    $this->accounts->startActivation($this->user, '2580');

    expect($this->accounts->verifyPin($this->accounts->accountOf($this->user), '2580'))->toBeFalse();
});

test('a new pin unlocks the account once it is activated, and the old one stops at once', function () {
    $account = activatedAccount($this);
    $account->update(['failed_pin_attempts' => 5, 'locked_at' => now()]);

    $code = $this->accounts->startActivation($this->user, '7319');
    expect($this->accounts->verifyPin($account, '2580'))->toBeFalse();
    Notification::assertSentTo($this->user, fn(PhoneAccountNotification $sent) => $sent->event === PhoneAccountEvent::PinChanged);

    $this->accounts->activate($this->accounts->awaitingActivation(USSD_PHONE), $code);

    expect($this->accounts->verifyPin($account, '2580'))->toBeFalse()
        ->and($this->accounts->verifyPin($account, '7319'))->toBeTrue();
});

test('the same number can be used in two organisations but only once in each', function () {
    activatedAccount($this);
    PhoneAccount::factory()->create(['tenant_id' => otherUssdTenant()->id, 'phone' => USSD_PHONE]);

    expect(PhoneAccount::query()->where('phone', USSD_PHONE)->count())->toBe(2);
    PhoneAccount::factory()->create(['tenant_id' => $this->tenant->id, 'phone' => USSD_PHONE]);
})->throws(UniqueConstraintViolationException::class);

test('an account left on a number that moved to someone else does not block them', function () {
    $left = PhoneAccount::factory()->create(['tenant_id' => $this->tenant->id, 'phone' => USSD_PHONE]);

    $this->accounts->startActivation($this->user, '2580');

    expect(PhoneAccount::query()->find($left->id))->toBeNull();
});

test('an account stops working at once when its user may no longer use it', function (Closure $change) {
    $account = activatedAccount($this);
    expect($this->accounts->currentUser($account)?->id)->toBe($this->user->id);

    $change($this->user, $this->staff);

    expect($this->accounts->currentUser($account))->toBeNull();
})->with([
    'suspended' => [fn(User $user) => $user->update(['status' => UserStatus::Suspended])],
    'user deleted' => [fn(User $user) => $user->delete()],
    'number changed' => [fn(User $user, Staff $staff) => $staff->update(['phone' => '+233244000001'])],
    'no branch' => [fn(User $user, Staff $staff) => $staff->update(['branch_id' => null])],
    'staff deleted' => [fn(User $user, Staff $staff) => $staff->delete()],
]);

test('changing the number or deleting the staff record or user removes the account', function (Closure $change) {
    $account = activatedAccount($this);

    $change($this->user, $this->staff);

    expect(PhoneAccount::query()->find($account->id))->toBeNull();
})->with([
    'number corrected' => [fn(User $user, Staff $staff) => app(StaffService::class)->correctPhone($staff, '+233244000001', 'admin@example.com')],
    'staff deleted' => [fn(User $user, Staff $staff) => app(StaffService::class)->delete($staff)],
    'user deleted' => [fn(User $user) => app(UserService::class)->delete($user)],
]);

test('editing a staff record removes the account only when the number changes', function (string $number, bool $isKept) {
    $account = activatedAccount($this);

    $this->actingAs($this->user)->put(route('staff.update', $this->staff), [
        'first_name' => 'Renamed',
        'last_name' => $this->staff->last_name,
        'email' => $this->staff->email,
        'phone_country' => 'GH',
        'phone_number' => $number,
        'department_id' => $this->staff->department_id,
        'position_id' => $this->staff->position_id,
        'branch_id' => $this->branch->id,
    ])->assertSessionHasNoErrors();

    expect($this->staff->refresh()->first_name)->toBe('Renamed')
        ->and(PhoneAccount::query()->whereKey($account->id)->exists())->toBe($isKept);
})->with([['0244123456', true], ['0244000001', false]]);

test('resetting or deleting an organisation removes its accounts only', function () {
    $account = activatedAccount($this);
    $tenant = otherUssdTenant();
    $other = PhoneAccount::factory()->create(['tenant_id' => $tenant->id]);

    Artisan::spy();
    $setup = $this->mock(NewTenantSetupService::class);
    $setup->shouldReceive('handleReset')->once();
    (new TenantResetService($setup, $this->accounts))->reset($this->tenant);
    tenancy()->initialize($this->tenant);

    expect(PhoneAccount::query()->pluck('id')->all())->toBe([$other->id])->not->toContain($account->id);

    $tenant->deleteQuietly();
    expect(PhoneAccount::query()->count())->toBe(0);
});

test('each email is complete in both languages', function (PhoneAccountEvent $event, string $locale) {
    app()->setLocale($locale);
    $mail = (new PhoneAccountNotification($event, 'Savanna Trust', now()->toImmutable()))->toMail($this->user);

    expect($mail->subject)->toContain('Savanna Trust')
        ->and(implode(' ', $mail->introLines))->not->toContain('notifications.')->toContain('Savanna Trust');
})->with(PhoneAccountEvent::cases())->with(['en', 'fr']);
