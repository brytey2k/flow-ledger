<?php

declare(strict_types=1);

uses(Tests\LandlordTestCase::class);
use Inertia\Testing\AssertableInertia as Assert;

test('register route renders the self-registration halted page', function () {
    $this->get(route('landlord.register'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Auth/Landlord/RegisterHalted')
            ->where('orgUrl', config('app.org_url')));
});
