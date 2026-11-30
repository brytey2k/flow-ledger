<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\DTOs\Landlord\TenantDataToolFilters;
use App\Enums\Tenant\LedgerPostingKind;
use App\Enums\Tenant\LedgerPostingStatus;
use App\Enums\TenantDataTool;
use App\Features\AccountingIntegration;
use App\Jobs\SendLedgerPostingToAccounting;
use App\Models\Tenant\Cashbook;
use App\Models\Tenant\CashbookEntry;
use App\Models\Tenant\LedgerPosting;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\RetirementRequest;
use App\Services\LedgerDeliveryService;
use App\Services\LedgerJournalBuilder;
use App\Services\LedgerPostingService;
use App\Services\SettingsService;
use App\Services\TenantDataToolService;
use App\Services\TenantFixUpService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Laravel\Pennant\Feature;
use Mockery\MockInterface;

beforeEach(function () {
    $this->tenant->update(['idp_tenant_id' => (string) Str::uuid()]);
    Feature::for($this->tenant)->activate(AccountingIntegration::class);
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => true, 'base_url' => null, 'live_from' => null]);
});
afterEach(function () {
    Feature::for($this->tenant)->forget(AccountingIntegration::class);
});

function fundedCashbookForRecordingTest(string $balance = '10000.00'): Cashbook
{
    return Cashbook::factory()->create([
        'branch_id' => test()->branch->id,
        'currency_id' => test()->branch->currency_id,
        'balance' => $balance,
    ]);
}
function approvedAdvanceForRecordingTest(string $amount = '300.00'): PaymentRequest
{
    return PaymentRequest::factory()->advance()->create([
        'status' => 'approved',
        'branch_id' => test()->branch->id,
        'currency_id' => test()->branch->currency_id,
        'total_amount' => $amount,
    ]);
}
function disburseForRecordingTest(PaymentRequest $request): void
{
    test()->actingAs(test()->user)->post(route('disbursements.store', $request))->assertRedirect();
}
function receiptForRecordingTest(string $entryDate): CashbookEntry
{
    test()->actingAs(test()->user)->post(route('cashbook.store', test()->branch), [
        'amount' => '80.00',
        'entry_date' => $entryDate,
        'reference' => 'BANK-1',
    ])->assertRedirect();

    return CashbookEntry::query()->latest('id')->firstOrFail();
}
test('a disbursement records one pending journal for the payment request', function () {
    fundedCashbookForRecordingTest();
    $request = approvedAdvanceForRecordingTest();

    disburseForRecordingTest($request);

    $posting = LedgerPosting::query()->sole();
    expect($posting->kind)->toBe(LedgerPostingKind::Entry)
        ->and($posting->status)->toBe(LedgerPostingStatus::Pending)
        ->and($posting->sourceable_type)->toBe(PaymentRequest::class)
        ->and($posting->sourceable_id)->toBe($request->id)
        ->and($posting->external_id)->toStartWith('flow-ledger:posting:')
        ->and($posting->payload)->toBeNull()
        ->and(array_column($posting->source_snapshot['lines'], 'role'))->toBe(['staff_advances', 'branch_cash']);
});
test('a settlement records one journal for the retirement', function () {
    fundedCashbookForRecordingTest();
    $retirement = RetirementRequest::factory()->approved()->create([
        'payment_request_id' => PaymentRequest::factory()->advance()->create([
            'status' => 'disbursed',
            'disbursed_at' => now(),
            'branch_id' => $this->branch->id,
            'total_amount' => '100.00',
        ])->id,
        'difference_type' => 'refund_to_company',
        'difference_amount' => '100.00',
        'no_money_spent' => true,
    ]);

    $this->actingAs($this->user)->post(route('retirement-requests.settle', $retirement))->assertRedirect();

    $posting = LedgerPosting::query()->sole();
    expect($posting->sourceable_type)->toBe(RetirementRequest::class)
        ->and($posting->sourceable_id)->toBe($retirement->id)
        ->and(array_column($posting->source_snapshot['lines'], 'role'))->toBe(['staff_advances', 'branch_cash']);
});
test('a manual receipt records a journal dated on the receipt', function () {
    fundedCashbookForRecordingTest();

    $entry = receiptForRecordingTest(today()->subDays(2)->toDateString());

    $posting = LedgerPosting::query()->sole();
    expect($posting->sourceable_type)->toBe('cashbook_entry')
        ->and($posting->sourceable_id)->toBe($entry->id)
        ->and($posting->source_snapshot['date'])->toBe(today()->subDays(2)->toDateString())
        ->and($posting->source_snapshot['reference'])->toBe('BANK-1');
});
test('nothing is recorded once a landlord has withdrawn the integration', function () {
    Feature::for($this->tenant)->deactivate(AccountingIntegration::class);
    fundedCashbookForRecordingTest();

    disburseForRecordingTest(approvedAdvanceForRecordingTest());

    expect(LedgerPosting::query()->count())->toBe(0);
});
test('nothing is recorded while the tenant has the integration switched off', function () {
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => false, 'base_url' => null, 'live_from' => null]);
    fundedCashbookForRecordingTest();

    disburseForRecordingTest(approvedAdvanceForRecordingTest());

    expect(LedgerPosting::query()->count())->toBe(0);
});
test('cash movements go through untouched while the integration is off', function (Closure $switchOff) {
    Http::preventStrayRequests();
    Queue::fake();
    $switchOff();
    $cashbook = fundedCashbookForRecordingTest();
    $request = approvedAdvanceForRecordingTest('300.00');
    $retirement = RetirementRequest::factory()->approved()->create([
        'payment_request_id' => PaymentRequest::factory()->advance()->create([
            'status' => 'disbursed',
            'disbursed_at' => now(),
            'branch_id' => $this->branch->id,
            'total_amount' => '100.00',
        ])->id,
        'difference_type' => 'refund_to_company',
        'difference_amount' => '100.00',
        'no_money_spent' => true,
    ]);

    disburseForRecordingTest($request);
    $this->actingAs($this->user)->post(route('retirement-requests.settle', $retirement))->assertSessionHasNoErrors()->assertSessionMissing('error');
    $receipt = receiptForRecordingTest(today()->toDateString());
    $this->actingAs($this->user)->delete(route('cashbook.destroy', [$this->branch, $receipt]))->assertSessionMissing('error');

    expect($request->refresh()->status)->toBe('disbursed')
        ->and($retirement->refresh()->status)->toBe('settled')
        ->and(CashbookEntry::query()->find($receipt->id))->toBeNull()
        ->and($cashbook->refresh()->balance)->toBe('9800.00')
        ->and(LedgerPosting::query()->count())->toBe(0);
    Queue::assertNothingPushed();
    Http::assertNothingSent();
})->with([
    'switched off by the tenant' => [fn() => app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => false, 'base_url' => 'https://acme.business.example.com', 'live_from' => null])],
    'withdrawn by a landlord' => [fn() => Feature::for(test()->tenant)->deactivate(AccountingIntegration::class)],
]);
test('nothing is recorded for a tenant that is not linked to IAM', function () {
    $this->tenant->update(['idp_tenant_id' => null]);
    fundedCashbookForRecordingTest();

    disburseForRecordingTest(approvedAdvanceForRecordingTest());

    expect(LedgerPosting::query()->count())->toBe(0);
});
test('movements dated before go-live are left to the opening balances', function () {
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => true, 'base_url' => null, 'live_from' => today()->toDateString()]);
    fundedCashbookForRecordingTest();

    receiptForRecordingTest(today()->subDay()->toDateString());
    receiptForRecordingTest(today()->toDateString());

    expect(LedgerPosting::query()->pluck('source_snapshot')->pluck('date')->all())->toBe([today()->toDateString()]);
});
test('a disbursement refused for lack of cash records no journal', function () {
    fundedCashbookForRecordingTest('10.00');

    $this->actingAs($this->user)->post(route('disbursements.store', approvedAdvanceForRecordingTest('300.00')));

    expect(LedgerPosting::query()->count())->toBe(0);
});
test('deleting a receipt records a reversal of its journal', function () {
    fundedCashbookForRecordingTest();
    $entry = receiptForRecordingTest(today()->toDateString());
    $original = LedgerPosting::query()->sole();

    $this->actingAs($this->user)->delete(route('cashbook.destroy', [$this->branch, $entry]))->assertRedirect();

    $reversal = LedgerPosting::query()->where('kind', LedgerPostingKind::Reversal)->sole();
    expect($reversal->reverses_posting_id)->toBe($original->id)
        ->and($reversal->external_id)->toBe("{$original->external_id}:reversal")
        ->and($reversal->status)->toBe(LedgerPostingStatus::Pending)
        ->and(array_column($reversal->source_snapshot['lines'], 'side'))->toBe(['credit', 'debit']);
});
test('a receipt deleted after the integration is switched off is still reversed', function () {
    fundedCashbookForRecordingTest();
    $entry = receiptForRecordingTest(today()->toDateString());
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => false, 'base_url' => null, 'live_from' => null]);

    $this->actingAs($this->user)->delete(route('cashbook.destroy', [$this->branch, $entry]))->assertRedirect();

    expect(LedgerPosting::query()->where('kind', LedgerPostingKind::Reversal)->count())->toBe(1);
});
test('deleting a receipt from before go-live reverses nothing', function () {
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => true, 'base_url' => null, 'live_from' => today()->toDateString()]);
    fundedCashbookForRecordingTest();
    $entry = receiptForRecordingTest(today()->subDay()->toDateString());

    $this->actingAs($this->user)->delete(route('cashbook.destroy', [$this->branch, $entry]))->assertRedirect();

    expect(LedgerPosting::query()->count())->toBe(0);
});
test('a landlord reversing a disbursement reverses its journal', function () {
    fundedCashbookForRecordingTest();
    $request = approvedAdvanceForRecordingTest();
    disburseForRecordingTest($request);

    $result = app(TenantFixUpService::class)->reverseDisbursement($this->tenant, $request->id, 'admin@example.com');

    expect($result['ledger_journals_reversed'])->toBe(1)
        ->and(LedgerPosting::query()->where('kind', LedgerPostingKind::Reversal)->sole()->sourceable_id)->toBe($request->id);
});
test('a disbursement made again after a landlord reversal records a fresh journal', function () {
    fundedCashbookForRecordingTest();
    $request = approvedAdvanceForRecordingTest();
    disburseForRecordingTest($request);
    app(TenantFixUpService::class)->reverseDisbursement($this->tenant, $request->id, 'admin@example.com');

    disburseForRecordingTest($request->refresh());

    expect(LedgerPosting::query()->where('kind', LedgerPostingKind::Entry)->count())->toBe(2)
        ->and(LedgerPosting::query()->where('kind', LedgerPostingKind::Reversal)->count())->toBe(1);
});
test('data tools that delete cash movements are refused while the integration is on', function (TenantDataTool $tool) {
    expect(fn() => app(TenantDataToolService::class)->preview($this->tenant, $tool, new TenantDataToolFilters()))
        ->toThrow(LogicException::class, __('flash.tenants.data_tool_blocked_by_accounting'));
})->with([TenantDataTool::ClearPaymentRequests, TenantDataTool::ClearRetirements, TenantDataTool::ClearCashbook]);
test('data tools that keep cash movements still run while the integration is on', function () {
    expect(app(TenantDataToolService::class)->preview($this->tenant, TenantDataTool::RecalculateCashbookBalances, new TenantDataToolFilters()))
        ->toBeArray();
});
test('data tools that delete cash movements run once the integration is off', function () {
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => false, 'base_url' => null, 'live_from' => null]);

    expect(app(TenantDataToolService::class)->preview($this->tenant, TenantDataTool::ClearCashbook, new TenantDataToolFilters()))
        ->toBeArray();
});
test('a disbursement goes through when its journal cannot be built, keeping the journal to prepare later', function () {
    Exceptions::fake();
    $this->partialMock(LedgerJournalBuilder::class, fn(MockInterface $mock) => $mock->shouldReceive('disbursement')->andThrow(new RuntimeException('Unexpected item data.')));
    fundedCashbookForRecordingTest();
    $request = approvedAdvanceForRecordingTest();

    disburseForRecordingTest($request);

    $posting = LedgerPosting::query()->sole();
    expect($request->refresh()->status)->toBe('disbursed')
        ->and(CashbookEntry::query()->where('sourceable_id', $request->id)->exists())->toBeTrue()
        ->and($posting->status)->toBe(LedgerPostingStatus::Unprepared)
        ->and($posting->sourceable_id)->toBe($request->id)
        ->and($posting->source_snapshot['date'])->toBe(today()->toDateString())
        ->and($posting->last_error)->not->toContain('Unexpected item data.');
    Exceptions::assertReported(fn(RuntimeException $exception): bool => $exception->getMessage() === 'Unexpected item data.');
});
test('a database error while building a journal still lets the disbursement through', function () {
    Exceptions::fake();
    $this->partialMock(LedgerJournalBuilder::class, fn(MockInterface $mock) => $mock->shouldReceive('disbursement')->andReturnUsing(fn() => DB::select('select * from no_such_table')));
    fundedCashbookForRecordingTest();
    $request = approvedAdvanceForRecordingTest();

    disburseForRecordingTest($request);

    expect($request->refresh()->status)->toBe('disbursed')
        ->and(LedgerPosting::query()->sole()->status)->toBe(LedgerPostingStatus::Unprepared);
});
test('send now prepares an unprepared journal again on its first date and queues it', function () {
    Exceptions::fake();
    config(['accounting-integration.queue_connection' => 'redis']);
    Queue::fake();
    $this->partialMock(LedgerJournalBuilder::class, fn(MockInterface $mock) => $mock->shouldReceive('disbursement')->andThrow(new RuntimeException('Unexpected item data.')));
    fundedCashbookForRecordingTest();
    disburseForRecordingTest(approvedAdvanceForRecordingTest());
    $posting = LedgerPosting::query()->sole();
    app()->forgetInstance(LedgerJournalBuilder::class);
    $this->travel(3)->days();

    $this->actingAs($this->user)
        ->post(route('ledger-postings.retry', $posting))
        ->assertSessionHas('success', __('accounting.postings.retry_queued'));

    $posting->refresh();
    expect($posting->status)->toBe(LedgerPostingStatus::Pending)
        ->and($posting->last_error)->toBeNull()
        ->and($posting->source_snapshot['date'])->toBe(today()->subDays(3)->toDateString())
        ->and(array_column($posting->source_snapshot['lines'], 'role'))->toBe(['staff_advances', 'branch_cash']);
    Queue::assertPushed(SendLedgerPostingToAccounting::class, fn(SendLedgerPostingToAccounting $job): bool => $job->postingId === $posting->id);
});
test('send now leaves a journal that still cannot be built as it was', function () {
    Exceptions::fake();
    Queue::fake();
    $this->partialMock(LedgerJournalBuilder::class, fn(MockInterface $mock) => $mock->shouldReceive('disbursement')->andThrow(new RuntimeException('Unexpected item data.')));
    fundedCashbookForRecordingTest();
    disburseForRecordingTest(approvedAdvanceForRecordingTest());
    $posting = LedgerPosting::query()->sole();

    $this->actingAs($this->user)
        ->post(route('ledger-postings.retry', $posting))
        ->assertSessionHas('error', __('accounting.postings.still_unprepared'));

    expect($posting->refresh()->status)->toBe(LedgerPostingStatus::Unprepared);
    Queue::assertNothingPushed();
});
test('a receipt deleted before its journal was prepared owes nothing and sends no reversal', function () {
    Exceptions::fake();
    $this->partialMock(LedgerJournalBuilder::class, fn(MockInterface $mock) => $mock->shouldReceive('manualReceipt')->andThrow(new RuntimeException('Unexpected receipt data.')));
    fundedCashbookForRecordingTest();
    $entry = receiptForRecordingTest(today()->toDateString());

    $this->actingAs($this->user)->delete(route('cashbook.destroy', [$this->branch, $entry]))->assertRedirect();

    expect(LedgerPosting::query()->sole()->status)->toBe(LedgerPostingStatus::Reversed);
});
test('an unprepared journal is never sent to Business', function () {
    Http::preventStrayRequests();
    $posting = LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Unprepared, 'source_snapshot' => ['date' => today()->toDateString(), 'currency' => '', 'description' => 'Journal not prepared yet', 'reference' => null, 'lines' => []]]);

    app(LedgerDeliveryService::class)->send($posting->id);

    expect($posting->refresh()->status)->toBe(LedgerPostingStatus::Unprepared)
        ->and($posting->attempts)->toBe(0);
    Http::assertNothingSent();
});
test('a journal already prepared again is not rebuilt or queued by a second send now', function () {
    Exceptions::fake();
    config(['accounting-integration.queue_connection' => 'redis']);
    Queue::fake();
    $this->partialMock(LedgerJournalBuilder::class, fn(MockInterface $mock) => $mock->shouldReceive('disbursement')->andThrow(new RuntimeException('Unexpected item data.')));
    fundedCashbookForRecordingTest();
    disburseForRecordingTest(approvedAdvanceForRecordingTest());
    $stale = LedgerPosting::query()->sole();
    app()->forgetInstance(LedgerJournalBuilder::class);
    expect(app(LedgerPostingService::class)->prepareAgain(LedgerPosting::query()->sole()))->toBeTrue();

    expect(app(LedgerPostingService::class)->prepareAgain($stale))->toBeFalse()
        ->and($stale->status)->toBe(LedgerPostingStatus::Pending);
});
test('a reversal that could not be saved at all is not counted', function () {
    Exceptions::fake();
    fundedCashbookForRecordingTest();
    $entry = receiptForRecordingTest(today()->toDateString());
    // Another journal already holds the reversal's id, so even the "could not be prepared" record can't be saved.
    LedgerPosting::factory()->create(['external_id' => LedgerPosting::query()->sole()->external_id . ':reversal']);
    $this->partialMock(LedgerJournalBuilder::class, fn(MockInterface $mock) => $mock->shouldReceive('reversal')->andThrow(new RuntimeException('Unexpected reversal data.')));

    expect(app(LedgerPostingService::class)->reverseFor($entry))->toBe(0);
});
