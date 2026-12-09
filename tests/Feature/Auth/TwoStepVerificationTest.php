<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\PermissionKey;
use App\Enums\Tenant\UserStatus;
use App\Features\LocalAuth;
use App\Features\VerifyLoginWithIdp;
use App\Models\Tenant\User;
use App\Notifications\AccountLockedNotification;
use App\Notifications\TwoStepResetNotification;
use App\Services\IdpAccessVerificationService;
use App\Services\LoginAttemptLimiter;
use App\Services\MfaService;
use App\Services\SettingsService;
use App\Support\Auth\IdpEndSession;
use App\Support\Auth\IdpSignIn;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Pennant\Feature;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    // The per-IP route throttle is not what these tests are about; the account lockout is.
    $this->withoutMiddleware(Illuminate\Routing\Middleware\ThrottleRequests::class);
});

/** A workspace user who signs in with a password, with two-step verification on unless $enabled is false. */
function twoStepTenantUser(Tests\TenantAppTestCase $test, bool $enabled = true): User
{
    $user = User::factory()->create([
        'email' => Str::uuid()->toString() . '@example.com',
        'password' => Hash::make('Correct-Password-1!'),
        'first_name' => 'Ama',
        'last_name' => 'Mensah',
        'branch_id' => $test->branch->id,
        'status' => UserStatus::Active,
    ]);

    if ($enabled) {
        $user->forceFill(['mfa_secret' => app(Google2FA::class)->generateSecretKey(32), 'mfa_confirmed_at' => now()])->save();
    }

    return $user;
}

/** @return list<string> */
function twoStepTenantRecoveryCodes(User $user): array
{
    return app(MfaService::class)->regenerateRecoveryCodes($user);
}

function twoStepTenantCode(User $user): string
{
    return app(Google2FA::class)->getCurrentOtp((string) $user->fresh()?->mfa_secret);
}

function twoStepTenantSignIn(Tests\TenantAppTestCase $test, User $user, string $password = 'Correct-Password-1!'): Illuminate\Testing\TestResponse
{
    return $test->post(route('do-login'), ['email' => $user->email, 'password' => $password]);
}

/** @param list<string> $amr */
function twoStepSsoSession(array $amr): array
{
    return [IdpSignIn::SESSION_KEY => ['amr' => $amr, 'auth_time' => null], IdpEndSession::SESSION_KEY => 'the-id-token'];
}

// ── Signing in with a password ────────────────────────────────────────────────

test('a password alone does not sign in someone with two-step verification on', function () {
    $user = twoStepTenantUser($this);

    $response = $this->post(route('do-login'), ['email' => $user->email, 'password' => 'Correct-Password-1!', 'remember' => '1']);

    $response->assertRedirect(route('mfa.challenge'));
    $this->assertGuest();
    expect(collect($response->headers->getCookies())->contains(fn($cookie) => str_starts_with($cookie->getName(), 'remember_web')))->toBeFalse();
});
test('the code from the app finishes signing in, keeping "remember me"', function () {
    $user = twoStepTenantUser($this);
    $this->post(route('do-login'), ['email' => $user->email, 'password' => 'Correct-Password-1!', 'remember' => '1']);

    $this->get(route('mfa.challenge'))->assertOk()
        ->assertInertia(fn(Assert $page) => $page->component('Auth/Tenant/MfaChallenge')->where('recoveryCode', null));
    $response = $this->post(route('mfa.challenge.verify'), ['code' => twoStepTenantCode($user)]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
    expect(collect($response->headers->getCookies())->contains(fn($cookie) => str_starts_with($cookie->getName(), 'remember_web')))->toBeTrue();
});
test('someone without two-step verification signs in with the password as before', function () {
    $user = twoStepTenantUser($this, enabled: false);

    twoStepTenantSignIn($this, $user)->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});
test('a password sign-in does not inherit an earlier single sign-on in the same browser session', function () {
    app(SettingsService::class)->setRequiresTwoStep(true);
    $user = twoStepTenantUser($this, enabled: false);

    $this->withSession(twoStepSsoSession(['pwd', 'mfa']));
    twoStepTenantSignIn($this, $user)->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
    $this->get(route('dashboard'))
        ->assertRedirect(route('mfa.show'))
        ->assertSessionMissing(IdpSignIn::SESSION_KEY)
        ->assertSessionMissing(IdpEndSession::SESSION_KEY);
});
test('signing in with a password clears a force sign-out, so the new session is not ended at once', function () {
    $user = twoStepTenantUser($this, enabled: false);
    Cache::put("force_logout:{$user->id}", true, now()->addDay());

    twoStepTenantSignIn($this, $user)->assertRedirect(route('dashboard'));

    $this->get(route('dashboard'))->assertOk();
    $this->assertAuthenticatedAs($user);
});
test('a recovery code signs in once', function () {
    $user = twoStepTenantUser($this);
    $code = twoStepTenantRecoveryCodes($user)[0];

    twoStepTenantSignIn($this, $user);
    $this->post(route('mfa.challenge.verify'), ['recovery_code' => strtolower($code)])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);

    $this->post(route('logout'));
    twoStepTenantSignIn($this, $user);
    $this->post(route('mfa.challenge.verify'), ['recovery_code' => $code])->assertSessionHasErrors('recovery_code');
    $this->assertGuest();
});
test('a wrong recovery code opens the code page again in recovery code mode, with the code kept', function () {
    $user = twoStepTenantUser($this);

    twoStepTenantSignIn($this, $user);
    $this->from(route('mfa.challenge'))->post(route('mfa.challenge.verify'), ['recovery_code' => 'ABCD-EFGH'])
        ->assertRedirect(route('mfa.challenge'));

    $this->get(route('mfa.challenge'))->assertInertia(fn(Assert $page) => $page
        ->component('Auth/Tenant/MfaChallenge')
        ->where('recoveryCode', 'ABCD-EFGH')
        ->where('errors.recovery_code', __('two_step.wrong_recovery_code')));
});
test('a code works only once', function () {
    $user = twoStepTenantUser($this);
    $code = twoStepTenantCode($user);

    twoStepTenantSignIn($this, $user);
    $this->post(route('mfa.challenge.verify'), ['code' => $code])->assertRedirect(route('dashboard'));
    $this->post(route('logout'));

    twoStepTenantSignIn($this, $user);
    $this->post(route('mfa.challenge.verify'), ['code' => $code])->assertSessionHasErrors('code');
    $this->assertGuest();
});
test('five wrong codes start the sign-in again', function () {
    $user = twoStepTenantUser($this);
    twoStepTenantSignIn($this, $user);

    foreach (range(1, 4) as $ignored) {
        $this->post(route('mfa.challenge.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
    }

    $this->post(route('mfa.challenge.verify'), ['code' => '000000'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => __('two_step.too_many_attempts')]);
    $this->post(route('mfa.challenge.verify'), ['code' => twoStepTenantCode($user)])->assertRedirect(route('login'));
    $this->assertGuest();
});
test('the code page has a time limit', function () {
    $user = twoStepTenantUser($this);
    twoStepTenantSignIn($this, $user);

    $this->travel(config()->integer('mfa.challenge_ttl_minutes') + 1)->minutes();

    $this->post(route('mfa.challenge.verify'), ['code' => twoStepTenantCode($user)])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => __('two_step.sign_in_expired')]);
    $this->assertGuest();
});
test('someone suspended between the password and the code does not get in', function () {
    $user = twoStepTenantUser($this);
    twoStepTenantSignIn($this, $user);

    $user->update(['status' => UserStatus::Suspended]);

    $this->post(route('mfa.challenge.verify'), ['code' => twoStepTenantCode($user)])->assertRedirect(route('login'));
    $this->assertGuest();
});
test('the code page without a password step goes back to the sign-in page', function () {
    $this->get(route('mfa.challenge'))->assertRedirect(route('login'));
});
test('cancelling the code page forgets the password step', function () {
    $user = twoStepTenantUser($this);
    twoStepTenantSignIn($this, $user);

    $this->post(route('mfa.challenge.cancel'))->assertRedirect(route('login'));

    $this->get(route('mfa.challenge'))->assertRedirect(route('login'));
});
test('an account denied by the IdP access check never reaches the code page', function () {
    Feature::for($this->tenant)->activate(VerifyLoginWithIdp::class);
    $this->mock(IdpAccessVerificationService::class)->shouldReceive('userHasAccess')->andReturn(false);
    $user = twoStepTenantUser($this);

    twoStepTenantSignIn($this, $user)->assertSessionHasErrors(['email' => __('auth.access_denied')]);

    $this->get(route('mfa.challenge'))->assertRedirect(route('login'));
});

// ── Guessing ──────────────────────────────────────────────────────────────────

test('wrong codes count against the account, and a correct password alone does not clear them', function () {
    $user = twoStepTenantUser($this);

    foreach (range(1, LoginAttemptLimiter::MAX_ATTEMPTS / 2) as $ignored) {
        twoStepTenantSignIn($this, $user)->assertRedirect(route('mfa.challenge'));
        $this->post(route('mfa.challenge.verify'), ['code' => '000000']);
    }

    twoStepTenantSignIn($this, $user)->assertSessionHasErrors(['email' => __('auth.account_locked', ['minutes' => 15])]);
    $this->assertGuest();
});
test('a lock reached on the code page starts the sign-in again with how long to wait, and is reported', function () {
    Notification::fake();
    $user = twoStepTenantUser($this);

    foreach (range(1, LoginAttemptLimiter::MAX_ATTEMPTS - 2) as $ignored) {
        twoStepTenantSignIn($this, $user, 'Wrong-Password-1!');
    }
    twoStepTenantSignIn($this, $user)->assertRedirect(route('mfa.challenge'));

    // The tenth attempt, a wrong code, locks the account; the next code is not even checked.
    $this->post(route('mfa.challenge.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
    $this->post(route('mfa.challenge.verify'), ['code' => twoStepTenantCode($user)])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => __('auth.account_locked', ['minutes' => 15])]);
    $this->assertGuest();
    Notification::assertSentTo($user, AccountLockedNotification::class);
});
test('a right code releases the attempts', function () {
    $user = twoStepTenantUser($this);

    foreach (range(1, LoginAttemptLimiter::MAX_ATTEMPTS - 2) as $ignored) {
        twoStepTenantSignIn($this, $user, 'Wrong-Password-1!');
    }
    twoStepTenantSignIn($this, $user);
    $this->post(route('mfa.challenge.verify'), ['code' => twoStepTenantCode($user)])->assertRedirect(route('dashboard'));
    $this->post(route('logout'));

    foreach (range(1, LoginAttemptLimiter::MAX_ATTEMPTS - 2) as $ignored) {
        twoStepTenantSignIn($this, $user, 'Wrong-Password-1!');
    }
    twoStepTenantSignIn($this, $user)->assertRedirect(route('mfa.challenge'));
});

// ── Resetting a password ──────────────────────────────────────────────────────

test('resetting the password of someone with two-step verification on goes through the code page', function () {
    $user = twoStepTenantUser($this);
    $token = Password::broker()->createToken($user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'Brand-New-Password-9!',
        'password_confirmation' => 'Brand-New-Password-9!',
    ])->assertRedirect(route('mfa.challenge'));

    $this->assertGuest();
    $this->post(route('mfa.challenge.verify'), ['code' => twoStepTenantCode($user)])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
});

// ── Setting it up and managing it ─────────────────────────────────────────────

test('setting it up shows a QR code, and the right code turns it on and shows recovery codes once', function () {
    $user = twoStepTenantUser($this, enabled: false);
    $this->actingAs($user);

    $this->get(route('mfa.show'))->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Account/TwoStep')
        ->where('managedExternally', false)
        ->where('enabled', false)
        ->where('setup.qrSvg', fn(string $svg) => str_contains($svg, '<svg'))
        ->where('setup.secret', fn(string $secret) => preg_match('/^([A-Z2-7]{4} )+[A-Z2-7]{1,4}$/', $secret) === 1)
        ->where('remainingRecoveryCodes', null)
        ->where('mayDisable', true));

    $this->post(route('mfa.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');
    expect($user->fresh()?->hasMfaEnabled())->toBeFalse();

    $this->post(route('mfa.confirm'), ['code' => twoStepTenantCode($user)])->assertRedirect(route('mfa.recovery-codes'));
    $this->get(route('mfa.recovery-codes'))->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Account/RecoveryCodes')
        ->has('codes', 8)
        ->where('homeUrl', route('dashboard')));
    expect($user->fresh()?->hasMfaEnabled())->toBeTrue()
        ->and(Activity::query()->where('event', 'auth.mfa_enabled')->where('subject_id', $user->id)->exists())->toBeTrue();

    // Shown only straight after they are made.
    $this->get(route('mfa.recovery-codes'))->assertRedirect(route('mfa.show'));
});
test('new recovery codes need a current code and replace the old ones', function () {
    $user = twoStepTenantUser($this);
    $old = twoStepTenantRecoveryCodes($user);
    $this->actingAs($user);

    $this->post(route('mfa.regenerate'), ['code' => '000000'])->assertSessionHasErrors('code');

    $this->post(route('mfa.regenerate'), ['code' => twoStepTenantCode($user)])->assertRedirect(route('mfa.recovery-codes'));

    expect(app(MfaService::class)->useRecoveryCode($user->fresh(), $old[1]))->toBeFalse()
        ->and(app(MfaService::class)->remainingRecoveryCodes($user))->toBe(8);
});
test('turning it off needs a current code or a recovery code', function () {
    $user = twoStepTenantUser($this);
    $codes = twoStepTenantRecoveryCodes($user);
    $this->actingAs($user);

    $this->delete(route('mfa.disable'), ['code' => '000000'])->assertSessionHasErrors('code');
    expect($user->fresh()?->hasMfaEnabled())->toBeTrue();

    $this->delete(route('mfa.disable'), ['code' => $codes[0]])->assertRedirect(route('mfa.show'));
    expect($user->fresh()?->hasMfaEnabled())->toBeFalse()
        ->and(app(MfaService::class)->remainingRecoveryCodes($user))->toBe(0);
});
test('it cannot be turned off in a workspace that requires it', function () {
    $user = twoStepTenantUser($this);
    app(SettingsService::class)->setRequiresTwoStep(true);
    $this->actingAs($user);

    $this->get(route('mfa.show'))->assertOk()->assertInertia(fn(Assert $page) => $page
        ->where('enabled', true)
        ->where('setup', null)
        ->where('remainingRecoveryCodes', app(MfaService::class)->remainingRecoveryCodes($user))
        ->where('mayDisable', false));
    $this->delete(route('mfa.disable'), ['code' => twoStepTenantCode($user)])->assertForbidden();
    expect($user->fresh()?->hasMfaEnabled())->toBeTrue();
});
test('someone signed in through single sign-on is told their provider handles it, and cannot set up Flow Ledger\'s', function () {
    $user = twoStepTenantUser($this, enabled: false);
    $this->actingAs($user)->withSession(twoStepSsoSession(['pwd', 'mfa']));

    $this->get(route('mfa.show'))->assertOk()->assertInertia(fn(Assert $page) => $page
        ->where('managedExternally', true)
        ->where('idpUrl', config('sso.idp_url'))
        ->where('setup', null));
    $this->post(route('mfa.confirm'), ['code' => '123456'])->assertForbidden();
    expect($user->fresh()?->mfa_secret)->toBeNull();
});

test('a sys-admin impersonating someone cannot see or change their two-step verification', function () {
    $user = twoStepTenantUser($this, enabled: false);
    $this->actingAs($user)->withSession(['impersonated' => true]);

    $this->get(route('dashboard'))->assertOk()->assertDontSee(route('mfa.show'));
    $this->get(route('mfa.show'))->assertForbidden();
    $this->post(route('mfa.confirm'), ['code' => '123456'])->assertForbidden();
    $this->post(route('mfa.regenerate'), ['code' => '123456'])->assertForbidden();
    $this->delete(route('mfa.disable'), ['code' => '123456'])->assertForbidden();

    expect($user->fresh()?->mfa_secret)->toBeNull();
});

// ── Requiring it ──────────────────────────────────────────────────────────────

test('when the workspace requires it, a password user without it must set it up before anything else', function () {
    $user = twoStepTenantUser($this, enabled: false);
    app(SettingsService::class)->setRequiresTwoStep(true);
    $this->actingAs($user);

    $this->get(route('dashboard'))->assertRedirect(route('mfa.show'))->assertSessionHas('info', __('two_step.required_setup_workspace'));
    $this->get(route('mfa.show'))->assertOk();
    $this->get(route('session.keep-alive'))->assertNoContent();
    $this->post(route('logout'))->assertRedirect(route('login'));
});
test('when the workspace requires it, a password user who has it goes straight in', function () {
    $user = twoStepTenantUser($this);
    app(SettingsService::class)->setRequiresTwoStep(true);

    $this->actingAs($user)->get(route('dashboard'))->assertOk();
});
test('when the workspace requires it, a single sign-on user whose sign-in included a code goes straight in', function () {
    $user = twoStepTenantUser($this, enabled: false);
    app(SettingsService::class)->setRequiresTwoStep(true);

    $this->actingAs($user)->withSession(twoStepSsoSession(['pwd', 'otp', 'mfa']))->get(route('dashboard'))->assertOk();
});
test('when the workspace requires it, a single sign-on user without a code is sent to the IdP for one through the workspace\'s own SSO start', function () {
    $user = twoStepTenantUser($this, enabled: false);
    app(SettingsService::class)->setRequiresTwoStep(true);

    $this->actingAs($user)->withSession(twoStepSsoSession(['pwd']))
        ->get(route('users.index'))
        ->assertRedirect(route('sso.start', ['step_up' => 1]));

    expect(session('url.intended'))->toBe(route('users.index'));
    $this->assertGuest();
});
test('the SSO start passes a step-up on to the central sign-in with the browser binding', function () {
    $location = (string) $this->get(route('sso.start', ['step_up' => 1]))->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

    expect($location)->toContain('/auth/sso/redirect')
        ->and($query['step_up'] ?? null)->toBe('1')
        ->and($query['bind'] ?? '')->not->toBe('')
        ->and($query['return_to'] ?? null)->toBe(route('login'));
});
test('where password sign-in is off, every session needs the IdP\'s code, even one that did not record it', function () {
    Feature::for($this->tenant)->deactivate(LocalAuth::class);
    $user = twoStepTenantUser($this);
    app(SettingsService::class)->setRequiresTwoStep(true);

    $this->actingAs($user)->get(route('dashboard'))->assertRedirectContains('step_up=1');
});
test('a sys-admin impersonating someone is never asked for their code', function () {
    $user = twoStepTenantUser($this, enabled: false);
    app(SettingsService::class)->setRequiresTwoStep(true);

    $this->actingAs($user)->withSession(['impersonated' => true])->get(route('dashboard'))->assertOk();
});
test('when it is not required, nobody is redirected', function () {
    $this->actingAs(twoStepTenantUser($this, enabled: false))->withSession(twoStepSsoSession(['pwd']))
        ->get(route('dashboard'))->assertOk();
});

// ── The users page ────────────────────────────────────────────────────────────

test('the users page offers the requirement to a workspace with password sign-in', function () {
    $this->actingAs($this->user)->get(route('users.index'))
        ->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Users/Index')
        ->where('passwordSignInAllowed', true)
        ->where('requiresTwoStep', false)
        ->where('can.managePermissions', true));
});
test('the users page words the requirement for a workspace that signs in only through single sign-on', function () {
    Feature::for($this->tenant)->deactivate(LocalAuth::class);

    $this->actingAs($this->user)->withSession(twoStepSsoSession(['mfa']))
        ->get(route('users.index'))->assertOk()->assertInertia(fn(Assert $page) => $page->where('passwordSignInAllowed', false));
});
test('an administrator can require it, and the change is recorded', function () {
    $this->actingAs($this->user)->from(route('users.index'))
        ->put(route('users.mfa.requirement'), ['require_two_step' => '1'])
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('success', __('two_step.users.now_required'));

    expect(app(SettingsService::class)->requiresTwoStep())->toBeTrue()
        ->and(Activity::query()->where('event', 'settings.updated')->where('properties->key', 'require_two_step')->exists())->toBeTrue();
});
test('only someone who can manage user permissions can require it or reset someone\'s', function () {
    $this->user->roles()->detach();
    $this->user->givePermissionTo(PermissionKey::AccessUsers->value);
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    $other = twoStepTenantUser($this);

    $this->actingAs($this->user->fresh())->put(route('users.mfa.requirement'), ['require_two_step' => '1'])->assertForbidden();
    $this->actingAs($this->user->fresh())->delete(route('users.mfa.reset', $other))->assertForbidden();

    expect(app(SettingsService::class)->requiresTwoStep())->toBeFalse()
        ->and($other->fresh()?->hasMfaEnabled())->toBeTrue();
});
test('an administrator can reset the two-step verification of someone who lost their phone', function () {
    $other = twoStepTenantUser($this);

    $this->actingAs($this->user)->get(route('users.index'))
        ->assertInertia(fn(Assert $page) => $page->where('users', fn($users) => collect($users)->firstWhere('id', $other->id)['hasTwoStep'] === true));

    $this->actingAs($this->user)->from(route('users.index'))->delete(route('users.mfa.reset', $other))
        ->assertSessionHas('success', __('two_step.users.reset_done', ['name' => 'Ama Mensah']));

    expect($other->fresh()?->hasMfaEnabled())->toBeFalse()
        ->and(Activity::query()->where('event', 'auth.mfa_reset')->where('causer_id', $this->user->id)->exists())->toBeTrue();
});
test('the person whose two-step verification an administrator resets is emailed who did it', function () {
    Notification::fake();
    $other = twoStepTenantUser($this);

    $this->actingAs($this->user)->from(route('users.index'))->delete(route('users.mfa.reset', $other))->assertSessionHas('success');

    $admin = trim($this->user->first_name . ' ' . $this->user->last_name);
    Notification::assertSentTo($other, TwoStepResetNotification::class, function (TwoStepResetNotification $notification) use ($other, $admin): bool {
        $mail = $notification->toMail($other);
        $lines = implode(' ', $mail->introLines);

        return $notification->resetBy === $admin
            && $mail->greeting === __('notifications.greeting', ['name' => 'Ama'])
            && str_contains($lines, $admin)
            && str_contains($lines, __('notifications.two_step_reset.not_you'));
    });
    Notification::assertCount(1);
});
test('turning your own two-step verification off sends no reset email', function () {
    Notification::fake();
    $user = twoStepTenantUser($this);

    app(MfaService::class)->disable($user);

    Notification::assertNothingSent();
});
test('nobody can reset their own two-step verification from the users page, nor while impersonating', function () {
    $own = twoStepTenantUser($this);
    $own->assignRole($this->role);
    $other = twoStepTenantUser($this);

    $this->actingAs($own)->delete(route('users.mfa.reset', $own))->assertForbidden();
    $this->actingAs($this->user)->withSession(['impersonated' => true])->delete(route('users.mfa.reset', $other))->assertForbidden();

    expect($own->fresh()?->hasMfaEnabled())->toBeTrue()->and($other->fresh()?->hasMfaEnabled())->toBeTrue();
});

// ── Resetting it from the server ─────────────────────────────────────────────

test('the server command resets a workspace user\'s two-step verification and emails them', function () {
    Notification::fake();
    $user = twoStepTenantUser($this);
    twoStepTenantRecoveryCodes($user);
    $tenantId = $this->tenant->getTenantKey();

    $this->artisan('tenant:reset-mfa', ['tenant' => $tenantId, 'email' => strtoupper($user->email)])
        ->expectsConfirmation("Reset two-step verification for [{$user->email}] of [{$tenantId}]? Only do this once you have confirmed who is asking.", 'yes')
        ->assertSuccessful();

    expect($user->fresh()?->hasMfaEnabled())->toBeFalse()
        ->and(app(MfaService::class)->remainingRecoveryCodes($user))->toBe(0)
        ->and(Activity::query()->where('event', 'auth.mfa_reset')->where('subject_id', $user->id)->first()?->properties?->get('reset_via'))->toBe('server');
    Notification::assertSentTo($user, TwoStepResetNotification::class, fn(TwoStepResetNotification $notification): bool => $notification->resetBy === null
        && str_contains(implode(' ', $notification->toMail($user)->introLines), config()->string('app.name') . ' support'));
});
test('the server command leaves two-step verification on when the reset is not confirmed', function () {
    Notification::fake();
    $user = twoStepTenantUser($this);
    $tenantId = $this->tenant->getTenantKey();

    $this->artisan('tenant:reset-mfa', ['tenant' => $tenantId, 'email' => $user->email])
        ->expectsConfirmation("Reset two-step verification for [{$user->email}] of [{$tenantId}]? Only do this once you have confirmed who is asking.", 'no')
        ->assertFailed();

    expect($user->fresh()?->hasMfaEnabled())->toBeTrue();
    Notification::assertNothingSent();
});
test('the server command refuses an unknown workspace or email, and has nothing to reset for someone without it', function () {
    $user = twoStepTenantUser($this, enabled: false);
    $tenantId = $this->tenant->getTenantKey();

    $this->artisan('tenant:reset-mfa', ['tenant' => 'no-such-workspace', 'email' => $user->email])->assertFailed();
    $this->artisan('tenant:reset-mfa', ['tenant' => $tenantId, 'email' => 'nobody@example.com'])->assertFailed();
    $this->artisan('tenant:reset-mfa', ['tenant' => $tenantId, 'email' => $user->email])
        ->expectsOutputToContain('nothing to reset')
        ->assertSuccessful();
});

// ── Signing out ───────────────────────────────────────────────────────────────

test('a plain sign-out of a single sign-on session ends only Flow Ledger and says so', function () {
    $this->actingAs($this->user)->withSession(twoStepSsoSession(['mfa']))
        ->post(route('logout'))->assertRedirect(route('login'));

    $this->assertGuest();
    $this->get(route('login'))->assertOk()->assertInertia(fn(Assert $page) => $page->where('ssoSignOutUrl', IdpEndSession::url(null)));
});
test('a plain sign-out of a password session does not mention single sign-on', function () {
    $this->actingAs($this->user)->post(route('logout'));

    $this->get(route('login'))->assertOk()->assertInertia(fn(Assert $page) => $page->where('ssoSignOutUrl', null));
});
test('signing out of all apps hands the ID token back to the IdP', function () {
    $location = (string) $this->actingAs($this->user)->withSession(twoStepSsoSession(['mfa']))
        ->post(route('logout.everywhere'))->headers->get('Location');

    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
    expect($location)->toStartWith(rtrim(config()->string('sso.idp_url'), '/') . '/connect/end-session?')
        ->and($query['id_token_hint'])->toBe('the-id-token')
        ->and($query['post_logout_redirect_uri'])->toBe(route('login'));
    $this->assertGuest();
});
test('the menu offers "sign out of all apps" only to single sign-on sessions', function () {
    $this->actingAs($this->user)->withSession(twoStepSsoSession(['mfa']))
        ->get(route('dashboard'))->assertOk()->assertInertia(fn(Assert $page) => $page->where('shell.signedInWithIdp', true));

    $this->flushSession();
    $this->actingAs($this->user)->get(route('dashboard'))->assertOk()->assertInertia(fn(Assert $page) => $page->where('shell.signedInWithIdp', false));
});
test('the sign-in page shows the fixed message for a known error code and ignores free text', function () {
    $this->get(route('login', ['sso_error' => 'second_step_not_completed']))->assertOk()
        ->assertInertia(fn(Assert $page) => $page->where('ssoError', __('sso.errors.second_step_not_completed')));
    $this->get(route('login', ['sso_error' => 'Your account is locked, call +233 000 000 000']))->assertOk()
        ->assertInertia(fn(Assert $page) => $page->where('ssoError', null))
        ->assertDontSee('call +233');
});
