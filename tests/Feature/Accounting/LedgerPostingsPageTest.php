<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\LedgerPostingStatus;
use App\Enums\Tenant\PermissionKey;
use App\Features\AccountingIntegration;
use App\Jobs\SendLedgerPostingToAccounting;
use App\Models\Tenant\LedgerPosting;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Laravel\Pennant\Feature;

beforeEach(function () {
    $this->tenant->update(['idp_tenant_id' => (string) Str::uuid()]);
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => true, 'base_url' => 'https://acme.business.example.com', 'live_from' => null]);
});
afterEach(function () {
    Feature::for($this->tenant)->forget(AccountingIntegration::class);
});

test('the page lists journals with their status, Business journal and any problem', function () {
    LedgerPosting::factory()->create([
        'status' => LedgerPostingStatus::Posted,
        'journal_number' => 'JE-000041',
    ]);
    LedgerPosting::factory()->create([
        'status' => LedgerPostingStatus::AwaitingMapping,
        'last_error' => 'No Business account picked for expense under cost code FUEL.',
    ]);

    $this->actingAs($this->user)
        ->get(route('ledger-postings.index'))
        ->assertOk()
        ->assertSee('JE-000041')
        ->assertSee('GHS 100.00')
        ->assertSee(__('accounting.postings.statuses.posted'))
        ->assertSee('No Business account picked for expense under cost code FUEL.');
});
test('the most recently recorded journal is listed first', function () {
    LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Posted, 'journal_number' => 'JE-000043', 'created_at' => now()->subDays(2)]);
    LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Posted, 'journal_number' => 'JE-000044', 'created_at' => now()->subDays(5)]);
    LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Posted, 'journal_number' => 'JE-000045', 'created_at' => now()->subDay()]);

    $this->actingAs($this->user)
        ->get(route('ledger-postings.index'))
        ->assertOk()
        ->assertSeeInOrder(['JE-000045', 'JE-000043', 'JE-000044']);
});
test('the page can be narrowed to one status', function () {
    LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Posted, 'journal_number' => 'JE-000041']);
    LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Blocked, 'journal_number' => 'JE-000042']);

    $this->actingAs($this->user)
        ->get(route('ledger-postings.index', ['status' => 'blocked']))
        ->assertOk()
        ->assertSee('JE-000042')
        ->assertDontSee('JE-000041');
});
test('the page warns when the integration is switched off', function () {
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => false, 'base_url' => null, 'live_from' => null]);

    $this->actingAs($this->user)
        ->get(route('ledger-postings.index'))
        ->assertOk()
        ->assertSee(__('accounting.postings.not_active'));
});
test('the page needs the view ledger postings permission', function () {
    $this->role->revokePermissionTo(PermissionKey::ViewLedgerPostings->value);

    $this->actingAs($this->user)->get(route('ledger-postings.index'))->assertForbidden();
});
test('the page is hidden once a landlord has withdrawn the integration', function () {
    Feature::for($this->tenant)->deactivate(AccountingIntegration::class);

    $this->actingAs($this->user)->get(route('ledger-postings.index'))->assertNotFound();
});
test('a journal not yet with Business can be sent straight away', function () {
    config(['accounting-integration.queue_connection' => 'redis']);
    Queue::fake();
    $posting = LedgerPosting::factory()->create(['next_attempt_at' => now()->addHour(), 'last_error' => 'Business could not be reached.']);

    $this->actingAs($this->user)
        ->post(route('ledger-postings.retry', $posting))
        ->assertSessionHas('success', __('accounting.postings.retry_queued'));

    expect($posting->refresh()->next_attempt_at?->isFuture())->toBeFalse();
    Queue::assertPushed(SendLedgerPostingToAccounting::class, fn(SendLedgerPostingToAccounting $job): bool => $job->postingId === $posting->id);
});
test('a journal Business already holds is not sent again', function () {
    Queue::fake();
    $posting = LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Received, 'receipt_id' => (string) Str::uuid()]);

    $this->actingAs($this->user)
        ->post(route('ledger-postings.retry', $posting))
        ->assertSessionHas('error', __('accounting.postings.cannot_retry'));

    Queue::assertNothingPushed();
});
test('sending a journal straight away needs the manage accounting integration permission', function () {
    $this->role->revokePermissionTo(PermissionKey::ManageAccountingIntegration->value);

    $this->actingAs($this->user)->post(route('ledger-postings.retry', LedgerPosting::factory()->create()))->assertForbidden();
});
test('the sidebar links to both screens while the integration is offered', function () {
    $this->actingAs($this->user)
        ->get(route('ledger-postings.index'))
        ->assertSee(route('accounting-integration.edit'))
        ->assertSee(__('navigation.ledger_postings'));
});
test('the sidebar drops both links once a landlord has withdrawn the integration', function () {
    Feature::for($this->tenant)->deactivate(AccountingIntegration::class);

    $this->actingAs($this->user)
        ->get(route('settings.index'))
        ->assertOk()
        ->assertDontSee(route('accounting-integration.edit'))
        ->assertDontSee(route('ledger-postings.index'));
});
