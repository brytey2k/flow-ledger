<?php

declare(strict_types=1);

uses(Tests\LandlordTestCase::class);
use App\Models\Landlord\User;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * CSRF protection as the browser meets it: Laravel skips the check while running tests unless told otherwise.
 */
function enforceCsrfForLandlordSessionTimeout(): void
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
function landlordXsrfHeaderFor(string $sessionToken): string
{
    return app('encrypter')->encrypt(
        CookieValuePrefix::create('XSRF-TOKEN', app('encrypter')->getKey()) . $sessionToken,
        PreventRequestForgery::serialized(),
    );
}

test('the landlord keep-alive answers 401 to the warning\'s request once the session has gone', function () {
    $this->getJson(route('landlord.session.keep-alive'), ['X-Requested-With' => 'XMLHttpRequest'])->assertUnauthorized();
});
test('the landlord keep-alive answers 401 once the session has expired', function () {
    $user = User::factory()->create();
    $this->actingAs($user, 'landlord')->get(route('landlord.session.keep-alive'))->assertNoContent();

    // What an expired session leaves behind: no signed in sys-admin.
    auth()->guard('landlord')->logout();
    session()->flush();

    $this->get(route('landlord.session.keep-alive'), ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => '*/*'])->assertUnauthorized();
});
test('every signed in landlord page shares the session timeout', function (string $routeName) {
    $user = User::factory()->create();

    $this->actingAs($user, 'landlord')->get(route($routeName))
        ->assertInertia(fn(Assert $page) => $page
            ->where('shell.area', 'landlord')
            ->where('shell.session.keepAliveUrl', route('landlord.session.keep-alive'))
            ->where('shell.session.logoutUrl', route('landlord.logout')));
})->with(['landlord.tenants.index', 'landlord.overview.index', 'landlord.mfa.show']);
test('the landlord sign-in page shares no session timeout', function () {
    $this->get(route('landlord.login'))->assertOk()->assertInertia(fn(Assert $page) => $page->where('shell', null));
});
test('the warning\'s sign out request, with the XSRF header, signs the sys-admin out', function () {
    enforceCsrfForLandlordSessionTimeout();
    $user = User::factory()->create();

    $this->actingAs($user, 'landlord')
        ->withSession(['_token' => 'session-timeout-token'])
        ->post(route('landlord.logout'), [], ['X-XSRF-TOKEN' => landlordXsrfHeaderFor('session-timeout-token'), 'X-Requested-With' => 'XMLHttpRequest'])
        ->assertRedirect(route('landlord.login'));

    $this->assertGuest('landlord');
});
test('a landlord sign out request without a matching XSRF header is refused', function () {
    enforceCsrfForLandlordSessionTimeout();
    $user = User::factory()->create();

    $this->actingAs($user, 'landlord')
        ->withSession(['_token' => 'session-timeout-token'])
        ->post(route('landlord.logout'), [], ['X-XSRF-TOKEN' => landlordXsrfHeaderFor('another-token'), 'X-Requested-With' => 'XMLHttpRequest'])
        ->assertStatus(419);

    $this->assertAuthenticatedAs($user, 'landlord');
});
