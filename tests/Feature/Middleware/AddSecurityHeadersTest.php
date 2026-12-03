<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use Illuminate\Support\Facades\Route;

test('responses carry the baseline security headers', function () {
    $response = $this->get(route('login'));

    $response->assertHeader('X-Content-Type-Options', 'nosniff');
    $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    $response->assertHeader('Permissions-Policy');
    expect($response->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'self'");
});
test('hsts is only sent over https', function () {
    $this->get(route('login'))->assertHeaderMissing('Strict-Transport-Security');

    $this->get(str_replace('http://', 'https://', route('login')))
        ->assertHeader('Strict-Transport-Security');
});
test('a header already set by the controller is not overridden', function () {
    $attachmentCsp = "sandbox; default-src 'none'";

    Route::get('/__test-headers', fn() => response('ok')->header('Content-Security-Policy', $attachmentCsp))
        ->middleware('web');

    $this->get('/__test-headers')->assertHeader('Content-Security-Policy', $attachmentCsp);
});
test('forms may lead to the IdP, so "sign out of all apps" can follow its redirect there', function () {
    config(['app.central_url' => 'flowledger.example', 'sso.idp_url' => 'https://iam.example.com:8443/']);

    expect($this->get(route('login'))->headers->get('Content-Security-Policy'))
        ->toContain("form-action 'self' flowledger.example https://iam.example.com:8443;");
});
test('forms may lead to the console, so exiting impersonation can follow its redirect there', function () {
    config(['app.central_url' => 'flowledger.example', 'sso.idp_url' => '']);

    expect($this->get(route('login'))->headers->get('Content-Security-Policy'))
        ->toContain("form-action 'self' flowledger.example;");
});
test('without a central domain or a usable IdP address, forms may only lead to this site', function () {
    config(['app.central_url' => '', 'sso.idp_url' => '']);

    expect($this->get(route('login'))->headers->get('Content-Security-Policy'))->toContain("form-action 'self';");
});
