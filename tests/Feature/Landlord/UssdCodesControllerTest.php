<?php

declare(strict_types=1);

uses(Tests\LandlordTestCase::class);

use App\Enums\AuditLogStatus;
use App\Models\Landlord\AuditLog;
use App\Models\Landlord\UssdChannel;
use App\Models\Landlord\UssdSessionLog;
use Inertia\Testing\AssertableInertia as Assert;

test('only system administrators can open or change the shared codes', function () {
    $code = UssdChannel::factory()->create();

    $this->get(route('landlord.ussd-codes.index'))->assertRedirect(route('landlord.login'));
    $this->post(route('landlord.ussd-codes.store'), ['name' => 'Shared'])->assertRedirect(route('landlord.login'));
    $this->put(route('landlord.ussd-codes.update', $code), ['name' => 'Changed'])->assertRedirect(route('landlord.login'));
    $this->post(route('landlord.ussd-codes.url', $code))->assertRedirect(route('landlord.login'));
    expect(UssdChannel::query()->sole()->name)->toBe('Main code');
});

test('a shared code is added, completed and turned on, and each change is audited without its url', function () {
    $this->actingAs($this->landlordUser, 'landlord');

    $this->post(route('landlord.ussd-codes.store'), ['name' => 'Shared'])->assertRedirect(route('landlord.ussd-codes.index'));
    $code = UssdChannel::query()->sole();
    expect($code->isShared())->toBeTrue()->and($code->is_active)->toBeFalse();

    $this->get(route('landlord.ussd-codes.index'))->assertInertia(fn(Assert $page) => $page
        ->component('Landlord/UssdCodes/Index')
        ->where('callback.url', fn(string $url): bool => UssdChannel::hashToken(basename($url)) === $code->token_hash)
        ->where('codes.0.name', 'Shared')
        ->etc());

    $this->put(route('landlord.ussd-codes.update', $code), [
        'name' => 'Shared', 'service_code' => '*928*9#', 'provider_user_id' => 'FLOW', 'allowed_ips' => '203.0.113.7', 'is_active' => true,
    ])->assertSessionHasNoErrors();
    $this->post(route('landlord.ussd-codes.url', $code));

    expect($code->refresh()->is_active)->toBeTrue();
    $logs = AuditLog::query()->whereNull('tenant_id')->orderBy('id')->get();
    expect($logs->pluck('action')->all())->toBe(['add-ussd-code', 'update-ussd-code', 'replace-ussd-code-url'])
        ->and($logs->pluck('status')->unique()->all())->toBe([AuditLogStatus::Completed])
        ->and($logs->pluck('landlord_user_email')->unique()->all())->toBe([$this->landlordUser->email])
        ->and($logs->toJson())->not->toContain($code->token_hash)->not->toContain('/api/ussd/');
});

test('a tenant\'s own code is not managed here', function () {
    $code = UssdChannel::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->actingAs($this->landlordUser, 'landlord');

    $this->get(route('landlord.ussd-codes.index'))->assertInertia(fn(Assert $page) => $page->where('codes', [])->where('usage.byCode', [])->etc());
    $this->put(route('landlord.ussd-codes.update', $code), ['name' => 'Changed'])->assertNotFound();
    $this->post(route('landlord.ussd-codes.url', $code))->assertNotFound();
});

test('usage is counted by code and by tenant, with sessions that never reached one apart', function () {
    $this->travelTo('2026-12-15 12:00:00');
    $this->tenant->setAttribute('name', 'Acme Ltd');
    $this->tenant->saveQuietly();
    $first = UssdChannel::factory()->create(['name' => 'A', 'service_code' => '*928*1#']);
    $second = UssdChannel::factory()->create(['name' => 'B', 'service_code' => '*928*2#']);
    $own = UssdChannel::factory()->create(['tenant_id' => $this->tenant->id]);
    UssdSessionLog::factory()->count(2)->create(['ussd_channel_id' => $first->id, 'tenant_id' => $this->tenant->id, 'started_at' => now()]);
    UssdSessionLog::factory()->create(['ussd_channel_id' => $second->id, 'tenant_id' => $this->tenant->id, 'started_at' => now()->subMonth()]);
    UssdSessionLog::factory()->create(['ussd_channel_id' => $second->id, 'tenant_id' => 'deleted-tenant', 'started_at' => now()]);
    UssdSessionLog::factory()->create(['ussd_channel_id' => $first->id, 'tenant_id' => null, 'started_at' => now()]);
    UssdSessionLog::factory()->create(['ussd_channel_id' => $own->id, 'tenant_id' => $this->tenant->id, 'started_at' => now()]);

    $this->actingAs($this->landlordUser, 'landlord')->get(route('landlord.ussd-codes.index'))->assertInertia(fn(Assert $page) => $page
        ->where('usage.byCode', [
            ['label' => 'A (*928*1#)', 'sessions' => [3, 0, 0, 0, 0, 0]],
            ['label' => 'B (*928*2#)', 'sessions' => [1, 1, 0, 0, 0, 0]],
        ])
        ->where('usage.byTenant', [
            ['label' => 'Acme Ltd', 'sessions' => [2, 1, 0, 0, 0, 0]],
            ['label' => 'deleted-tenant', 'sessions' => [1, 0, 0, 0, 0, 0]],
            ['label' => 'Never reached a tenant', 'sessions' => [1, 0, 0, 0, 0, 0]],
        ])
        ->etc());
});
