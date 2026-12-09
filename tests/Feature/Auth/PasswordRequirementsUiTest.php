<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * The live checklist itself is resources/js/components/auth/PasswordRequirements.tsx; its rules are tested in
 * PasswordRequirements.test.ts.
 */

test('reset password page is the React page that shows the live password requirements checklist', function () {
    $token = Password::createToken($this->user);

    $this->get(route('password.reset', ['token' => $token]))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page->component('Auth/Tenant/ResetPassword'));
});
test('change password page is the React page that shows the live password requirements checklist', function () {
    $this->actingAs($this->user)->get(route('password.change'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page->component('Auth/Tenant/ChangePassword')->where('errorMessages', []));
});
test('change password page lists every message of a rejected password', function () {
    $this->actingAs($this->user)
        ->from(route('password.change'))
        ->put(route('password.change.update'), ['current_password' => 'password', 'password' => 'short', 'password_confirmation' => 'short'])
        ->assertRedirect(route('password.change'));

    $this->get(route('password.change'))->assertInertia(fn(Assert $page) => $page
        ->where('errorMessages', fn($messages) => count($messages) > 1));
});
test('the checklist requirement count matches the server side password policy', function () {
    $rule = Illuminate\Validation\Rules\Password::defaults();

    $validator = validator(['password' => 'Abcdefghij1!'], ['password' => [$rule]]);
    expect($validator->passes())->toBeTrue();

    foreach (['Abcdefghij1', 'abcdefghij1!', 'ABCDEFGHIJ1!', 'Abcdefghijk!', 'Abcdef1!'] as $weak) {
        expect(validator(['password' => $weak], ['password' => [$rule]])->fails())->toBeTrue("{$weak} should fail");
    }
});
