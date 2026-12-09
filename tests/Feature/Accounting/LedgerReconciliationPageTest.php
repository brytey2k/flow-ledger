<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\LedgerReconciliationStatus;
use App\Enums\Tenant\PermissionKey;
use App\Features\AccountingIntegration;
use App\Jobs\ReconcileLedgerPeriod;
use App\Models\Tenant\Cashbook;
use App\Models\Tenant\CashbookEntry;
use App\Models\Tenant\LedgerReconciliation;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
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
        ->assertInertia(fn(Assert $page) => $page
            ->component('Tenant/Accounting/Reconciliation')
            ->where('notice.tone', 'warning')
            ->where('notice.message', trans_choice('accounting.reconciliation.differences_found', 1, ['count' => 1, 'month' => now()->translatedFormat('F Y')]))
            ->where('notice.ranAt', fn(string $ranAt) => $ranAt !== '')
            ->where('report.totals', [[
                'currency' => 'GHS',
                'total' => '300.00',
                'journals' => 2,
                'businessTotal' => '300.00',
                'businessJournals' => 2,
                'postedTotal' => '300.00',
                'businessLedgerTotal' => '300.00',
                'ledgerAgrees' => true,
            ]])
            ->where('report.differenceCount', 1)
            ->where('report.differences.0', fn($difference) => collect($difference)->only(['type', 'externalId', 'hasPosting', 'entryDescription', 'account', 'flowLedgerAmount', 'businessAmount'])->all() === [
                'type' => 'missing_in_business',
                'entryDescription' => null,
                'account' => null,
                'externalId' => 'flow-ledger:posting:00000000-0000-4000-8000-000000000001',
                'hasPosting' => false,
                'flowLedgerAmount' => 'GHS 100.00',
                'businessAmount' => '—',
            ]));
});
test('the page shows the debits and credits of each Business account on both sides', function () {
    LedgerReconciliation::factory()->create();

    $this->actingAs($this->user)
        ->get(route('ledger-postings.reconciliation'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('report.accounts', [
                [
                    'account' => '1111 · Petty Cash – Head Office',
                    'currency' => 'GHS',
                    'debitTotal' => '0.00',
                    'businessDebitTotal' => '0.00',
                    'creditTotal' => '300.00',
                    'businessCreditTotal' => '300.00',
                    'agrees' => true,
                ],
                [
                    'account' => '1150 · Staff Advances',
                    'currency' => 'GHS',
                    'debitTotal' => '300.00',
                    'businessDebitTotal' => '300.00',
                    'creditTotal' => '0.00',
                    'businessCreditTotal' => '0.00',
                    'agrees' => true,
                ],
            ]));
});
test('a month that agrees with Business says so', function () {
    LedgerReconciliation::factory()->create();

    $this->actingAs($this->user)
        ->get(route('ledger-postings.reconciliation'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('notice.tone', 'success')
            ->where('notice.message', __('accounting.reconciliation.matched', ['month' => now()->translatedFormat('F Y')])));
});
test('an earlier month can be chosen, back to go-live', function () {
    $lastMonth = now()->startOfMonth()->subMonth();
    LedgerReconciliation::factory()->failed()->create(['period' => $lastMonth->toDateString()]);

    $this->actingAs($this->user)
        ->get(route('ledger-postings.reconciliation', ['month' => $lastMonth->format('Y-m')]))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('month', $lastMonth->format('Y-m'))
            ->where('notice.tone', 'danger')
            ->where('notice.message', 'Business could not be read, so this month was not reconciled.')
            ->where('report', null)
            ->where('months', [
                ['value' => now()->startOfMonth()->format('Y-m'), 'label' => now()->startOfMonth()->translatedFormat('F Y')],
                ['value' => $lastMonth->format('Y-m'), 'label' => $lastMonth->translatedFormat('F Y')],
                ['value' => now()->startOfMonth()->subMonths(2)->format('Y-m'), 'label' => now()->startOfMonth()->subMonths(2)->translatedFormat('F Y')],
            ]));
});
test('a month not reconciled yet says when it will be', function () {
    $this->actingAs($this->user)
        ->get(route('ledger-postings.reconciliation'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('notice', ['tone' => 'info', 'message' => __('accounting.reconciliation.not_run', ['month' => now()->translatedFormat('F Y')]), 'ranAt' => null])
            ->where('report', null)
            ->where('canReconcile', true));
});
test('a difference about a cash movement names it and the branch whose cashbook holds it', function () {
    $cashbook = Cashbook::firstOrCreate(['branch_id' => $this->branch->id], ['currency_id' => $this->branch->currency_id, 'balance' => '0.00']);
    $entry = CashbookEntry::create([
        'cashbook_id' => $cashbook->id,
        'type' => 'credit',
        'amount' => '1234.50',
        'description' => 'Fuel for the field trip',
        'entry_date' => today(),
        'reference' => 'FT-17',
    ]);
    LedgerReconciliation::factory()->create([
        'status' => LedgerReconciliationStatus::Differences,
        'differences' => [[
            'type' => 'never_sent',
            'external_id' => null,
            'posting_id' => null,
            'cashbook_entry_id' => $entry->id,
            'account' => null,
            'date' => now()->toDateString(),
            'currency' => 'GHS',
            'flow_ledger_amount' => '1234.5',
            'business_amount' => null,
        ]],
        'difference_count' => 3,
    ]);

    $this->actingAs($this->user)
        ->get(route('ledger-postings.reconciliation'))
        ->assertInertia(fn(Assert $page) => $page
            ->where('report.differenceCount', 3)
            ->where('report.differences.0.entryDescription', 'Fuel for the field trip')
            ->where('report.differences.0.entryReference', 'FT-17')
            ->where('report.differences.0.entryBranchId', $this->branch->id)
            ->where('report.differences.0.flowLedgerAmount', 'GHS 1,234.50'));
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
        ->assertInertia(fn(Assert $page) => $page
            ->where('reconciliationAlert', ['month' => now()->format('Y-m'), 'label' => now()->translatedFormat('F Y')]));
});
test('ledger postings stays quiet when recent months agree', function () {
    LedgerReconciliation::factory()->create();
    LedgerReconciliation::factory()->withDifferences()->create(['period' => now()->startOfMonth()->subMonths(3)->toDateString()]);

    $this->actingAs($this->user)
        ->get(route('ledger-postings.index'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page->where('reconciliationAlert', null));
});
