<?php

declare(strict_types=1);

uses(Tests\LandlordTestCase::class);
use App\Models\Landlord\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('login form is accessible to guests', function () {
    $this->get(route('landlord.login'))->assertOk();
});
test('the login page makes the browser forget pages seen before signing out', function () {
    $this->get(route('landlord.login'))->assertInertia(fn(Assert $page) => expect($page->toArray()['clearHistory'] ?? null)->toBeTrue());
});
test('login form renders correct view', function () {
    $this->get(route('landlord.login'))->assertInertia(fn(Assert $page) => $page
        ->component('Auth/Landlord/Login')
        ->where('ssoUrl', route('sso.redirect', ['return_to' => route('landlord.login')]))
        ->where('errorMessages', [])
        ->where('ssoError', null)
        ->where('ssoSignOutUrl', null));
});
test('guest is redirected to the landlord login from a protected landlord page', function () {
    $this->get(route('landlord.tenants.index'))
        ->assertRedirect(route('landlord.login'));
});
test('landlord can login with valid credentials', function () {
    $user = User::factory()->create([
        'password' => Hash::make('Password1!'),
    ]);

    $this->post(route('landlord.do-login'), [
        'email' => $user->email,
        'password' => 'Password1!',
    ])->assertRedirect(route('landlord.tenants.index'));

    $this->assertAuthenticatedAs($user, 'landlord');
});
test('login fails with wrong password', function () {
    $user = User::factory()->create([
        'password' => Hash::make('CorrectPassword1!'),
    ]);

    $this->post(route('landlord.do-login'), [
        'email' => $user->email,
        'password' => 'WrongPassword!',
    ])->assertSessionHasErrors('email');

    $this->assertGuest('landlord');
});
test('login fails with nonexistent email', function () {
    $this->post(route('landlord.do-login'), [
        'email' => 'nobody@example.com',
        'password' => 'Password1!',
    ])->assertSessionHasErrors('email');

    $this->assertGuest('landlord');
});
test('login requires email', function () {
    $this->post(route('landlord.do-login'), [
        'password' => 'Password1!',
    ])->assertSessionHasErrors('email');
});
test('login requires valid email format', function () {
    $this->post(route('landlord.do-login'), [
        'email' => 'not-an-email',
        'password' => 'Password1!',
    ])->assertSessionHasErrors('email');
});
test('login requires password', function () {
    $user = User::factory()->create();

    $this->post(route('landlord.do-login'), [
        'email' => $user->email,
    ])->assertSessionHasErrors('password');
});
test('authenticated landlord can logout', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->post(route('landlord.logout'));

    $this->assertGuest('landlord');
});
test('logout redirects to landlord login', function () {
    $this->actingAs($this->landlordUser, 'landlord')
        ->post(route('landlord.logout'))
        ->assertRedirect(route('landlord.login'));
});
test('landlord account locks after repeated failures even with the correct password', function () {
    $this->withoutMiddleware(Illuminate\Routing\Middleware\ThrottleRequests::class);
    $user = User::factory()->create(['password' => Hash::make('Correct-Password-1!')]);

    for ($i = 0; $i < App\Services\LoginAttemptLimiter::MAX_ATTEMPTS; $i++) {
        $this->post(route('landlord.do-login'), ['email' => $user->email, 'password' => 'Wrong-Password-1!']);
    }

    $this->post(route('landlord.do-login'), ['email' => $user->email, 'password' => 'Correct-Password-1!'])
        ->assertSessionHasErrors('email');
    $this->assertGuest('landlord');
});
test('landlord keep-alive endpoint returns no content for a signed in landlord user', function () {
    $user = User::factory()->create();

    $this->get(route('landlord.session.keep-alive'))->assertRedirect(route('landlord.login'));
    $this->actingAs($user, 'landlord')->get(route('landlord.session.keep-alive'))->assertNoContent();
});
test('signed in landlord pages include the session timeout warning with the landlord urls', function () {
    config(['session.lifetime' => 30]);
    $user = User::factory()->create();

    $this->actingAs($user, 'landlord')->get(route('landlord.tenants.index'))
        ->assertInertia(fn(Assert $page) => $page
            ->where('shell.area', 'landlord')
            ->where('shell.session', [
                'lifetimeSeconds' => 1800,
                'warnSeconds' => 120,
                'keepAliveUrl' => route('landlord.session.keep-alive'),
                'loginUrl' => route('landlord.login'),
                'logoutUrl' => route('landlord.logout'),
            ]));
});

test('the sign-in limit cannot be avoided by changing the forwarded address', function () {
    foreach (range(1, 5) as $attempt) {
        $this->withHeader('X-Forwarded-For', "1.2.3.{$attempt}")
            ->post(route('landlord.do-login'), ['email' => "nobody{$attempt}@example.com", 'password' => 'wrong'])
            ->assertRedirect();
    }

    $this->withHeader('X-Forwarded-For', '1.2.3.6')
        ->post(route('landlord.do-login'), ['email' => 'nobody6@example.com', 'password' => 'wrong'])
        ->assertTooManyRequests();
});
