<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Models\Tenant\Currency;

test('the currency form keeps its own validation messages', function () {
    Currency::factory()->create(['name' => 'Taken Currency', 'short_name' => 'TKN']);

    $this->actingAs($this->user)
        ->post(route('currencies.store'), ['name' => 'Taken Currency', 'short_name' => 'TKN'])
        ->assertSessionHasErrors([
            'name' => __('validation.currency.name.unique'),
            'short_name' => __('validation.currency.short_name.unique'),
            'symbol' => __('validation.currency.symbol.required'),
        ]);
});
