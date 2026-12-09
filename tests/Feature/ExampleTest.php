<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use Inertia\Testing\AssertableInertia as Assert;

test('tenant dashboard requires authentication', function () {
    $response = $this->get(route('dashboard'));

    $response->assertRedirect(route('login'));
});
test('authenticated user can access dashboard', function () {
    $response = $this->actingAs($this->user)->get(route('dashboard'));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page->component('Tenant/Dashboard/Index'));
});
