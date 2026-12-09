<?php

declare(strict_types=1);

uses(Tests\LandlordTestCase::class);
use App\Models\Landlord\User as LandlordUser;
use App\Notifications\TwoStepResetNotification;
use App\Services\LoginAttemptLimiter;
use App\Services\MfaService;
use App\Support\Auth\IdpEndSession;
use App\Support\Auth\IdpSignIn;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function () {
    $this->withoutMiddleware(Illuminate\Routing\Middleware\ThrottleRequests::class);
});

function twoStepSysAdmin(bool $enabled = true): LandlordUser
{
    $user = LandlordUser::factory()->create(['password' => Hash::make('Correct-Password-1!')]);

    if ($enabled) {
        $user->forceFill(['mfa_secret' => app(Google2FA::class)->generateSecretKey(32), 'mfa_confirmed_at' => now()])->save();
        app(MfaService::class)->regenerateRecoveryCodes($user);
    }

    return $user;
}

function twoStepSysAdminCode(LandlordUser $user): string
{
    return app(Google2FA::class)->getCurrentOtp((string) $user->fresh()?->mfa_secret);
}

/** @param list<string> $amr */
function twoStepSysAdminSso(array $amr): array
{
    return [IdpSignIn::SESSION_KEY => ['amr' => $amr, 'auth_time' => null], IdpEndSession::SESSION_KEY => 'the-id-token'];
}

test('a sys-admin with two-step verification on signs in with the password and then the code', function () {
    $user = twoStepSysAdmin();

    $this->post(route('landlord.do-login'), ['email' => $user->email, 'password' => 'Correct-Password-1!'])
        ->assertRedirect(route('landlord.mfa.challenge'));
    $this->assertGuest('landlord');

    $this->get(route('landlord.mfa.challenge'))->assertOk()
        ->assertInertia(fn(Assert $page) => $page->component('Auth/Landlord/MfaChallenge'));
    $this->post(route('landlord.mfa.challenge.verify'), ['code' => twoStepSysAdminCode($user)])
        ->assertRedirect(route('landlord.tenants.index'));

    $this->assertAuthenticatedAs($user, 'landlord');
});
test('wrong sys-admin codes count against the account', function () {
    $user = twoStepSysAdmin();

    foreach (range(1, LoginAttemptLimiter::MAX_ATTEMPTS / 2) as $ignored) {
        $this->post(route('landlord.do-login'), ['email' => $user->email, 'password' => 'Correct-Password-1!']);
        $this->post(route('landlord.mfa.challenge.verify'), ['code' => '000000']);
    }

    $this->post(route('landlord.do-login'), ['email' => $user->email, 'password' => 'Correct-Password-1!'])
        ->assertSessionHasErrors(['email' => __('auth.account_locked', ['minutes' => 15])]);
    $this->assertGuest('landlord');
});

// ── Required of every sys-admin ───────────────────────────────────────────────

test('a password sys-admin without it can only set it up or sign out until they have', function () {
    config(['mfa.landlord_required' => true]);
    $user = twoStepSysAdmin(enabled: false);
    $this->actingAs($user, 'landlord');

    $this->get(route('landlord.tenants.index'))->assertRedirect(route('landlord.mfa.show'))
        ->assertSessionHas('info', __('two_step.required_setup_landlord'));
    $this->get(route('landlord.mfa.show'))->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Landlord/Account/TwoStep')
        ->where('enabled', false)
        ->where('setup.qrSvg', fn(string $svg) => str_contains($svg, '<svg')));
    $this->get(route('landlord.session.keep-alive'))->assertNoContent();

    $this->post(route('landlord.mfa.confirm'), ['code' => twoStepSysAdminCode($user)])->assertRedirect(route('landlord.mfa.recovery-codes'));
    $this->get(route('landlord.tenants.index'))->assertOk();
});
test('a sys-admin password sign-in does not inherit an earlier single sign-on in the same browser session', function () {
    config(['mfa.landlord_required' => true]);
    $user = twoStepSysAdmin(enabled: false);

    $this->withSession(twoStepSysAdminSso(['pwd', 'mfa']))
        ->post(route('landlord.do-login'), ['email' => $user->email, 'password' => 'Correct-Password-1!']);

    $this->assertAuthenticatedAs($user, 'landlord');
    $this->get(route('landlord.tenants.index'))
        ->assertRedirect(route('landlord.mfa.show'))
        ->assertSessionMissing(IdpSignIn::SESSION_KEY)
        ->assertSessionMissing(IdpEndSession::SESSION_KEY);
});
test('a required sys-admin cannot turn it off', function () {
    config(['mfa.landlord_required' => true]);
    $user = twoStepSysAdmin();
    $this->actingAs($user, 'landlord');

    $this->delete(route('landlord.mfa.disable'), ['code' => twoStepSysAdminCode($user)])->assertForbidden();
    expect($user->fresh()?->hasMfaEnabled())->toBeTrue();
});
test('a single sign-on sys-admin whose sign-in included a code goes straight in, without Flow Ledger\'s setup', function () {
    config(['mfa.landlord_required' => true]);

    $this->actingAs(twoStepSysAdmin(enabled: false), 'landlord')->withSession(twoStepSysAdminSso(['pwd', 'otp', 'mfa']))
        ->get(route('landlord.tenants.index'))->assertOk();
});
test('a single sign-on sys-admin without a code is sent to the IdP for one', function () {
    config(['mfa.landlord_required' => true]);

    $response = $this->actingAs(twoStepSysAdmin(enabled: false), 'landlord')->withSession(twoStepSysAdminSso(['pwd']))
        ->get(route('landlord.tenants.index'));

    $location = (string) $response->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
    expect(parse_url($location, PHP_URL_PATH))->toBe('/auth/sso/redirect')
        ->and($query['step_up'])->toBe('1')
        ->and($query['return_to'])->toBe(route('landlord.login'))
        ->and(session('url.intended'))->toBe(route('landlord.tenants.index'));
    $this->assertGuest('landlord');
});
test('the single sign-on sys-admin\'s account page points to their provider', function () {
    $this->actingAs(twoStepSysAdmin(enabled: false), 'landlord')->withSession(twoStepSysAdminSso(['pwd', 'mfa']))
        ->get(route('landlord.mfa.show'))->assertOk()->assertInertia(fn(Assert $page) => $page->where('managedExternally', true));
});
test('nothing is required when the setting is off', function () {
    config(['mfa.landlord_required' => false]);

    $this->actingAs(twoStepSysAdmin(enabled: false), 'landlord')->get(route('landlord.tenants.index'))->assertOk();
});

// ── Recovery and signing out ──────────────────────────────────────────────────

test('the reset command turns a sys-admin\'s two-step verification off once confirmed, and emails them', function () {
    Notification::fake();
    $user = twoStepSysAdmin();

    $this->artisan('landlord:reset-mfa', ['email' => strtoupper($user->email)])
        ->expectsConfirmation("Reset two-step verification for [{$user->email}]? Only do this once you have confirmed who is asking.", 'yes')
        ->assertSuccessful();

    expect($user->fresh()?->hasMfaEnabled())->toBeFalse()
        ->and(app(MfaService::class)->remainingRecoveryCodes($user))->toBe(0);
    Notification::assertSentTo($user, TwoStepResetNotification::class, function (TwoStepResetNotification $notification) use ($user): bool {
        $mail = $notification->toMail($user);

        return $notification->resetBy === null
            && $mail->greeting === __('notifications.greeting', ['name' => $user->name])
            && str_contains(implode(' ', $mail->introLines), __('notifications.two_step_reset.not_you_sys_admin'));
    });
});
test('the reset command leaves a sys-admin\'s two-step verification on, and sends nothing, when not confirmed', function () {
    Notification::fake();
    $user = twoStepSysAdmin();

    $this->artisan('landlord:reset-mfa', ['email' => $user->email])
        ->expectsConfirmation("Reset two-step verification for [{$user->email}]? Only do this once you have confirmed who is asking.", 'no')
        ->assertFailed();

    expect($user->fresh()?->hasMfaEnabled())->toBeTrue();
    Notification::assertNothingSent();
});
test('the reset command refuses an unknown email', function () {
    $this->artisan('landlord:reset-mfa', ['email' => 'nobody@landlord.test'])->assertFailed();
});
test('a plain sys-admin sign-out of a single sign-on session ends only Flow Ledger and says so', function () {
    $this->actingAs(twoStepSysAdmin(), 'landlord')->withSession(twoStepSysAdminSso(['mfa']))
        ->post(route('landlord.logout'))->assertRedirect(route('landlord.login'));

    $this->assertGuest('landlord');
    $this->get(route('landlord.login'))->assertOk()->assertInertia(fn(Assert $page) => $page->where('ssoSignOutUrl', IdpEndSession::url(null)));
});
test('a sys-admin signing out of all apps hands the ID token back to the IdP', function () {
    $location = (string) $this->actingAs(twoStepSysAdmin(), 'landlord')->withSession(twoStepSysAdminSso(['mfa']))
        ->post(route('landlord.logout.everywhere'))->headers->get('Location');

    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
    expect($query['id_token_hint'] ?? null)->toBe('the-id-token')
        ->and($query['post_logout_redirect_uri'] ?? null)->toBe(route('landlord.login'));
    $this->assertGuest('landlord');
});
test('the console sign-in page shows single sign-on failures by code only', function () {
    $this->get(route('landlord.login', ['sso_error' => 'not_authorised']))->assertOk()
        ->assertInertia(fn(Assert $page) => $page->where('ssoError', __('sso.errors.not_authorised')));
    $this->get(route('landlord.login', ['sso_error' => 'Call +233 000 000 000']))->assertOk()
        ->assertInertia(fn(Assert $page) => $page->where('ssoError', null))
        ->assertDontSee('Call +233');
});
