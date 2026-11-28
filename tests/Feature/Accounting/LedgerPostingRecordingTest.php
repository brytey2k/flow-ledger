<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\DTOs\Landlord\TenantDataToolFilters;
use App\Enums\Tenant\LedgerPostingKind;
use App\Enums\Tenant\LedgerPostingStatus;
use App\Enums\TenantDataTool;
use App\Features\AccountingIntegration;
use App\Models\Tenant\Cashbook;
use App\Models\Tenant\CashbookEntry;
use App\Models\Tenant\LedgerPosting;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\RetirementRequest;
use App\Services\SettingsService;
use App\Services\TenantDataToolService;
use App\Services\TenantFixUpService;
use Illuminate\Support\Str;
use Laravel\Pennant\Feature;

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
test('nothing is recorded while the landlord has not offered the integration', function () {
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
