<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * CSRF protection as the browser meets it: Laravel skips the check while running tests unless told otherwise.
 */
function enforceCsrfForSessionTimeout(): void
{
    app()->bind(PreventRequestForgery::class, fn() => new class (app(), app('encrypter')) extends PreventRequestForgery {
        protected function runningUnitTests(): bool
        {
            return false;
        }
    });
}

/**
 * The X-XSRF-TOKEN header the warning sends: the XSRF-TOKEN cookie's value, which Laravel encrypts.
 *
 * @param string $sessionToken
 */
function xsrfHeaderFor(string $sessionToken): string
{
    return app('encrypter')->encrypt(
        CookieValuePrefix::create('XSRF-TOKEN', app('encrypter')->getKey()) . $sessionToken,
        PreventRequestForgery::serialized(),
    );
}

test('the keep-alive answers 204 to a signed in user', function () {
    $this->actingAs($this->user)->get(route('session.keep-alive'))->assertNoContent();
});
test('the keep-alive sends a signed out page load to the sign-in page', function () {
    $this->get(route('session.keep-alive'))->assertRedirect(route('login'));
});
test('the keep-alive answers 401 to the warning\'s request once the session has gone', function () {
    $this->getJson(route('session.keep-alive'), ['X-Requested-With' => 'XMLHttpRequest'])->assertUnauthorized();
});
test('the keep-alive answers 401 once the session has expired', function () {
    $this->actingAs($this->user)->get(route('session.keep-alive'))->assertNoContent();

    // What an expired session leaves behind: no signed in user.
    auth()->guard('web')->logout();
    session()->flush();

    $this->get(route('session.keep-alive'), ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => '*/*'])->assertUnauthorized();
});
test('signed in pages share the session timeout props with the workspace urls', function () {
    config(['session.lifetime' => 3]);

    $this->actingAs($this->user)->get(route('dashboard'))
        ->assertInertia(fn(Assert $page) => $page
            ->where('shell.area', 'tenant')
            ->where('shell.session', [
                'lifetimeSeconds' => 180,
                'warnSeconds' => 90,
                'keepAliveUrl' => route('session.keep-alive'),
                'loginUrl' => route('login'),
                'logoutUrl' => route('logout'),
            ]));
});
test('signed out pages share no session timeout', function (string $routeName) {
    $this->get(route($routeName))->assertOk()->assertInertia(fn(Assert $page) => $page->where('shell', null));
})->with(['login', 'password.request']);
test('the warning\'s sign out request, with the XSRF header, signs out', function () {
    enforceCsrfForSessionTimeout();

    $this->actingAs($this->user)
        ->withSession(['_token' => 'session-timeout-token'])
        ->post(route('logout'), [], ['X-XSRF-TOKEN' => xsrfHeaderFor('session-timeout-token'), 'X-Requested-With' => 'XMLHttpRequest'])
        ->assertRedirect(route('login'));

    $this->assertGuest('web');
});
test('a sign out request without a matching XSRF header is refused', function () {
    enforceCsrfForSessionTimeout();

    $this->actingAs($this->user)
        ->withSession(['_token' => 'session-timeout-token'])
        ->post(route('logout'), [], ['X-XSRF-TOKEN' => xsrfHeaderFor('another-token'), 'X-Requested-With' => 'XMLHttpRequest'])
        ->assertStatus(419);

    $this->assertAuthenticatedAs($this->user, 'web');
});
