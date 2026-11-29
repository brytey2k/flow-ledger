<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\PermissionKey;
use App\Features\AccountingIntegration;
use App\Jobs\ReconcileLedgerPeriod;
use App\Models\Tenant\LedgerReconciliation;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Laravel\Pennant\Feature;

beforeEach(function () {
    $this->tenant->update(['idp_tenant_id' => (string) Str::uuid()]);
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => true, 'base_url' => 'https://acme.business.example.com', 'live_from' => now()->startOfMonth()->subMonths(2)->toDateString()]);
});
afterEach(function () {
    Feature::for($this->tenant)->forget(AccountingIntegration::class);
});

test('the page shows the month totals and each difference with what to do', function () {
    LedgerReconciliation::factory()->withDifferences()->create();

    $this->actingAs($this->user)
        ->get(route('ledger-postings.reconciliation'))
        ->assertOk()
        ->assertSee(trans_choice('accounting.reconciliation.differences_found', 1, ['count' => 1, 'month' => now()->translatedFormat('F Y')]))
        ->assertSee('300.00')
        ->assertSee(__('accounting.reconciliation.types.missing_in_business'))
        ->assertSee(__('accounting.reconciliation.next_steps.missing_in_business'));
});
test('the page shows the debits and credits of each Business account on both sides', function () {
    LedgerReconciliation::factory()->create();

    $this->actingAs($this->user)
        ->get(route('ledger-postings.reconciliation'))
        ->assertOk()
        ->assertSee(__('accounting.reconciliation.accounts_card'))
        ->assertSeeInOrder(['1111 · Petty Cash – Head Office', '1150 · Staff Advances', __('accounting.reconciliation.accounts_hint')]);
});
test('a month that agrees with Business says so', function () {
    LedgerReconciliation::factory()->create();

    $this->actingAs($this->user)
        ->get(route('ledger-postings.reconciliation'))
        ->assertOk()
        ->assertSee(__('accounting.reconciliation.matched', ['month' => now()->translatedFormat('F Y')]));
});
test('an earlier month can be chosen, back to go-live', function () {
    $lastMonth = now()->startOfMonth()->subMonth();
    LedgerReconciliation::factory()->failed()->create(['period' => $lastMonth->toDateString()]);

    $this->actingAs($this->user)
        ->get(route('ledger-postings.reconciliation', ['month' => $lastMonth->format('Y-m')]))
        ->assertOk()
        ->assertSee('Business could not be read')
        ->assertSee('value="' . now()->startOfMonth()->subMonths(2)->format('Y-m') . '"', false)
        ->assertDontSee('value="' . now()->startOfMonth()->subMonths(3)->format('Y-m') . '"', false);
});
test('a month not reconciled yet says when it will be', function () {
    $this->actingAs($this->user)
        ->get(route('ledger-postings.reconciliation'))
        ->assertOk()
        ->assertSee(__('accounting.reconciliation.not_run', ['month' => now()->translatedFormat('F Y')]));
});
test('the page needs the view ledger postings permission', function () {
    $this->role->revokePermissionTo(PermissionKey::ViewLedgerPostings->value);

    $this->actingAs($this->user)->get(route('ledger-postings.reconciliation'))->assertForbidden();
});
test('the page is hidden once a landlord has withdrawn the integration', function () {
    Feature::for($this->tenant)->deactivate(AccountingIntegration::class);

    $this->actingAs($this->user)->get(route('ledger-postings.reconciliation'))->assertNotFound();
});
test('reconcile now queues the month for a worker', function () {
    config(['accounting-integration.queue_connection' => 'redis']);
    Queue::fake();
    $month = now()->startOfMonth()->subMonth()->format('Y-m');

    $this->actingAs($this->user)
        ->post(route('ledger-postings.reconcile'), ['month' => $month])
        ->assertRedirect(route('ledger-postings.reconciliation', ['month' => $month]))
        ->assertSessionHas('success', __('accounting.reconciliation.queued'));

    Queue::assertPushed(ReconcileLedgerPeriod::class, fn(ReconcileLedgerPeriod $job): bool => $job->month === $month && $job->tenantId === $this->tenant->id);
});
test('reconcile now explains it runs nightly when there is no queue worker', function () {
    config(['accounting-integration.queue_connection' => 'sync']);
    Queue::fake();

    $this->actingAs($this->user)
        ->post(route('ledger-postings.reconcile'))
        ->assertSessionHas('error', __('accounting.reconciliation.runs_nightly'));

    Queue::assertNothingPushed();
});
test('reconcile now does nothing while the integration is off', function () {
    config(['accounting-integration.queue_connection' => 'redis']);
    Queue::fake();
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => false, 'base_url' => 'https://acme.business.example.com', 'live_from' => null]);

    $this->actingAs($this->user)
        ->post(route('ledger-postings.reconcile'))
        ->assertSessionHas('error', __('accounting.reconciliation.not_active'));

    Queue::assertNothingPushed();
});
test('reconcile now needs the manage accounting integration permission', function () {
    $this->role->revokePermissionTo(PermissionKey::ManageAccountingIntegration->value);

    $this->actingAs($this->user)->post(route('ledger-postings.reconcile'))->assertForbidden();
});
test('ledger postings warns when a recent month needs a look', function () {
    LedgerReconciliation::factory()->withDifferences()->create();

    $this->actingAs($this->user)
        ->get(route('ledger-postings.index'))
        ->assertOk()
        ->assertSee(__('accounting.reconciliation.banner', ['month' => now()->translatedFormat('F Y')]));
});
test('ledger postings stays quiet when recent months agree', function () {
    LedgerReconciliation::factory()->create();
    LedgerReconciliation::factory()->withDifferences()->create(['period' => now()->startOfMonth()->subMonths(3)->toDateString()]);

    $this->actingAs($this->user)
        ->get(route('ledger-postings.index'))
        ->assertOk()
        ->assertDontSee(__('accounting.reconciliation.banner_action'));
});
