<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\UserStatus;
use App\Features\DelegateIdentityToIdp;
use App\Features\LocalAuth;
use App\Models\Tenant\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Pennant\Feature;

test('forgot password form renders', function () {
    $response = $this->get(route('password.request'));

    $response->assertOk();
    $response->assertInertia(fn(Assert $page) => $page->component('Auth/Tenant/ForgotPassword')->where('errorMessages', []));
});
test('reset link sent for valid email', function () {
    Notification::fake();

    $response = $this->post(route('password.email'), [
        'email' => $this->user->email,
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('status');
    Notification::assertSentTo($this->user, ResetPassword::class);
});
test('reset link returns success for unknown email', function () {
    // Avoid email enumeration — always return the same status message
    $response = $this->post(route('password.email'), [
        'email' => 'nobody@example.com',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('status');
});
test('reset link fails validation without email', function () {
    $response = $this->post(route('password.email'), []);

    $response->assertSessionHasErrors(['email']);
});
test('reset link returns 403 when local auth disabled', function () {
    Feature::for($this->tenant)->deactivate(LocalAuth::class);

    $response = $this->post(route('password.email'), [
        'email' => $this->user->email,
    ]);

    $response->assertForbidden();
});
test('reset link not sent when identity delegated to idp', function () {
    Notification::fake();
    Feature::for($this->tenant)->activate(DelegateIdentityToIdp::class);

    $response = $this->post(route('password.email'), [
        'email' => $this->user->email,
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('status');
    Notification::assertNothingSent();
});
test('reset password form renders with token', function () {
    $token = Password::createToken($this->user);

    $response = $this->get(route('password.reset', ['token' => $token, 'email' => $this->user->email]));

    $response->assertOk();
    $response->assertInertia(fn(Assert $page) => $page
        ->component('Auth/Tenant/ResetPassword')
        ->where('token', $token)
        ->where('email', $this->user->email)
        ->where('errorMessages', []));
});
test('reset password form redirects to login when identity delegated to idp', function () {
    Feature::for($this->tenant)->activate(DelegateIdentityToIdp::class);
    $token = Password::createToken($this->user);

    $response = $this->get(route('password.reset', ['token' => $token]));

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('status');
});
test('the sign-in page shows why a reset link sent the person there', function () {
    Feature::for($this->tenant)->activate(DelegateIdentityToIdp::class);
    $token = Password::createToken($this->user);

    $this->followingRedirects()
        ->get(route('password.reset', ['token' => $token]))
        ->assertInertia(fn(Assert $page) => $page
            ->component('Auth/Tenant/Login')
            ->where('flash', [['type' => 'success', 'title' => null, 'messages' => [__('auth.password_managed_by_idp')]]]));
});
test('password reset succeeds and logs in', function () {
    $token = Password::createToken($this->user);

    $response = $this->post(route('password.update'), [
        'token' => $token,
        'email' => $this->user->email,
        'password' => 'Sturdy-Pass-2026!',
        'password_confirmation' => 'Sturdy-Pass-2026!',
    ]);

    $response->assertRedirect(route('dashboard'));
    $response->assertSessionHas('success');
    expect(Hash::check('Sturdy-Pass-2026!', $this->user->fresh()->password))->toBeTrue();
});
test('password reset for unverified invited user activates account and verifies email', function () {
    $invitedUser = User::factory()->unverified()->create([
        'branch_id' => $this->branch->id,
        'status' => UserStatus::Invited,
        'invited_at' => now(),
    ]);
    $token = Password::createToken($invitedUser);

    $response = $this->post(route('password.update'), [
        'token' => $token,
        'email' => $invitedUser->email,
        'password' => 'Sturdy-Pass-2026!',
        'password_confirmation' => 'Sturdy-Pass-2026!',
    ]);

    $response->assertRedirect(route('dashboard'));
    $invitedUser->refresh();
    expect($invitedUser->status)->toBe(UserStatus::Active);
    expect($invitedUser->activated_at)->not->toBeNull();
    expect($invitedUser->hasVerifiedEmail())->toBeTrue();
});
test('password reset for an already-active user does not change status', function () {
    $token = Password::createToken($this->user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $this->user->email,
        'password' => 'Sturdy-Pass-2026!',
        'password_confirmation' => 'Sturdy-Pass-2026!',
    ]);

    expect($this->user->fresh()->status)->toBe(UserStatus::Active);
});
test('password reset fails with invalid token', function () {
    $response = $this->post(route('password.update'), [
        'token' => 'invalid-token',
        'email' => $this->user->email,
        'password' => 'Sturdy-Pass-2026!',
        'password_confirmation' => 'Sturdy-Pass-2026!',
    ]);

    $response->assertSessionHasErrors(['email']);
});
test('password reset fails with mismatched confirmation', function () {
    $token = Password::createToken($this->user);

    $response = $this->post(route('password.update'), [
        'token' => $token,
        'email' => $this->user->email,
        'password' => 'Sturdy-Pass-2026!',
        'password_confirmation' => 'different456',
    ]);

    $response->assertSessionHasErrors(['password']);
});
test('password reset fails with short password', function () {
    $token = Password::createToken($this->user);

    $response = $this->post(route('password.update'), [
        'token' => $token,
        'email' => $this->user->email,
        'password' => 'short',
        'password_confirmation' => 'short',
    ]);

    $response->assertSessionHasErrors(['password']);
});
test('password reset returns 403 when local auth disabled', function () {
    Feature::for($this->tenant)->deactivate(LocalAuth::class);
    $token = Password::createToken($this->user);

    $response = $this->post(route('password.update'), [
        'token' => $token,
        'email' => $this->user->email,
        'password' => 'Sturdy-Pass-2026!',
        'password_confirmation' => 'Sturdy-Pass-2026!',
    ]);

    $response->assertForbidden();
});
test('password not reset when identity delegated to idp', function () {
    Feature::for($this->tenant)->activate(DelegateIdentityToIdp::class);
    $token = Password::createToken($this->user);
    $originalPassword = $this->user->password;

    $response = $this->post(route('password.update'), [
        'token' => $token,
        'email' => $this->user->email,
        'password' => 'Sturdy-Pass-2026!',
        'password_confirmation' => 'Sturdy-Pass-2026!',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('status');
    expect($this->user->fresh()->password)->toBe($originalPassword);
});
test('password reset rejects a password that is long enough but too simple', function () {
    $token = Password::createToken($this->user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $this->user->email,
        'password' => 'alllowercaseletters',
        'password_confirmation' => 'alllowercaseletters',
    ])->assertSessionHasErrors('password');
});
test('password reset rejects a password shorter than twelve characters', function () {
    $token = Password::createToken($this->user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $this->user->email,
        'password' => 'Ab1!short',
        'password_confirmation' => 'Ab1!short',
    ])->assertSessionHasErrors('password');
});
