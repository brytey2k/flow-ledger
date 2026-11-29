<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\LedgerPostingStatus;
use App\Enums\Tenant\LedgerReconciliationStatus;
use App\Features\AccountingIntegration;
use App\Models\Tenant\AccountingAccountMapping;
use App\Models\Tenant\Cashbook;
use App\Models\Tenant\CashbookEntry;
use App\Models\Tenant\LedgerPosting;
use App\Models\Tenant\LedgerReconciliation;
use App\Models\Tenant\User;
use App\Notifications\LedgerReconciliationDifferencesNotification;
use App\Services\LedgerReconciliationService;
use App\Services\SettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Laravel\Pennant\Feature;

const RECONCILIATION_BUSINESS_URL = 'https://acme.business.example.com';
const RECONCILIATION_JOURNALS_URL = RECONCILIATION_BUSINESS_URL . '/api/v1/external-journals/journals';
const RECONCILIATION_TOTALS_URL = RECONCILIATION_BUSINESS_URL . '/api/v1/external-journals/reconciliation';
const RECONCILIATION_ADVANCES_ACCOUNT = 2101;
const RECONCILIATION_CASH_ACCOUNT = 2111;

beforeEach(function () {
    config(['cache.default' => 'array']);
    Cache::flush();
    config([
        'accounting-integration.token_url' => 'https://iam.example.com/oauth/token',
        'accounting-integration.client_id' => 'flow-ledger-journals',
        'accounting-integration.client_secret' => 'journals-secret',
        'accounting-integration.allowed_hosts' => ['acme.business.example.com'],
        'accounting-integration.block_private_addresses' => false,
    ]);
    Http::preventStrayRequests();
    Notification::fake();

    $this->tenant->update(['idp_tenant_id' => (string) Str::uuid()]);
    Feature::for($this->tenant)->activate(AccountingIntegration::class);
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => true, 'base_url' => RECONCILIATION_BUSINESS_URL, 'live_from' => now()->startOfMonth()->toDateString()]);
});
afterEach(function () {
    Feature::for($this->tenant)->forget(AccountingIntegration::class);
});

/** A journal Business has received and posted: an advance of 100.00 paid from the branch's cash. */
function sentPostingForReconciliationTest(array $attributes = []): LedgerPosting
{
    $externalId = 'flow-ledger:posting:' . Str::uuid()->toString();
    $line = fn(int $accountId, string $side): array => ['account_id' => $accountId, 'side' => $side, 'amount' => '100.00', 'description' => null, 'project_code' => null, 'cost_center_code' => null];

    return LedgerPosting::factory()->create([
        'external_id' => $externalId,
        'status' => LedgerPostingStatus::Posted,
        'receipt_id' => (string) Str::uuid(),
        'journal_number' => 'JE-000041',
        'payload' => [
            'external_id' => $externalId,
            'kind' => 'entry',
            'related_external_id' => null,
            'source_transaction_date' => today()->toDateString(),
            'accounting_date' => today()->toDateString(),
            'currency' => 'GHS',
            'description' => 'Disbursement of payment request',
            'reference' => null,
            'lines' => [$line(RECONCILIATION_ADVANCES_ACCOUNT, 'debit'), $line(RECONCILIATION_CASH_ACCOUNT, 'credit')],
        ],
        ...$attributes,
    ]);
}
/**
 * How Business totals one account in /reconciliation.
 *
 * @param int $accountId
 * @param string $code
 * @param string $debits
 * @param string $credits
 *
 * @return array<string, mixed>
 */
function businessAccountForReconciliationTest(int $accountId, string $code, string $debits, string $credits): array
{
    return ['currency' => 'GHS', 'account_id' => $accountId, 'account_code' => $code, 'debit_total' => $debits, 'credit_total' => $credits, 'base_debit_total' => $debits, 'base_credit_total' => $credits];
}
/**
 * How Business lists a journal in /journals.
 *
 * @param LedgerPosting $posting
 * @param array<string, mixed> $overrides
 *
 * @return array<string, mixed>
 */
function businessRowForReconciliationTest(LedgerPosting $posting, array $overrides = []): array
{
    return [
        'receipt_id' => $posting->receipt_id ?? (string) Str::uuid(),
        'external_id' => $posting->external_id,
        'kind' => 'entry',
        'status' => 'posted',
        'requested_accounting_date' => $posting->source_snapshot['date'],
        'currency' => 'GHS',
        'debit_total' => $posting->total(),
        'credit_total' => $posting->total(),
        'journal' => ['number' => $posting->journal_number ?? 'JE-000099'],
        'error' => null,
        'posted_at' => now()->toIso8601String(),
        ...$overrides,
    ];
}
/**
 * Fakes Business: the month's journals on one page, its ledger's debit total per currency and, unless it is a
 * Business too old to give them (null), its ledger's totals per account.
 *
 * @param list<array<string, mixed>> $rows
 * @param array<string, string> $ledger
 * @param list<array<string, mixed>>|null $accounts
 */
function fakeBusinessForReconciliationTest(array $rows, array $ledger, array|null $accounts = null): void
{
    Http::fake([
        'https://iam.example.com/oauth/token' => Http::response(['access_token' => 'journals-token', 'token_type' => 'Bearer', 'expires_in' => 3600]),
        RECONCILIATION_JOURNALS_URL . '*' => Http::response(['data' => $rows, 'next_cursor' => count($rows), 'has_more' => false]),
        RECONCILIATION_TOTALS_URL . '*' => Http::response(['data' => [
            'as_of_sequence' => 42,
            'filters' => [],
            'received_totals' => [],
            'ledger_totals' => array_map(fn(string $currency, string $total): array => ['currency' => $currency, 'journal_count' => 1, 'debit_total' => $total, 'credit_total' => $total], array_keys($ledger), $ledger),
            ...($accounts === null ? [] : ['ledger_account_totals' => $accounts]),
        ]]),
    ]);
}
function reconcileThisMonthForTest(): LedgerReconciliation|null
{
    return app(LedgerReconciliationService::class)->reconcile(CarbonImmutable::now());
}
function manualReceiptForReconciliationTest(string $date): CashbookEntry
{
    return CashbookEntry::create([
        'cashbook_id' => (Cashbook::query()->where('branch_id', test()->branch->id)->first()
            ?? Cashbook::factory()->create(['branch_id' => test()->branch->id, 'currency_id' => test()->branch->currency_id]))->id,
        'type' => 'debit',
        'amount' => '250.00',
        'description' => 'Cash received from the bank',
        'entry_date' => $date,
        'reference' => 'CHQ-1001',
    ]);
}

test('a month where both sides agree is matched', function () {
    $first = sentPostingForReconciliationTest();
    $second = sentPostingForReconciliationTest(['journal_number' => 'JE-000042']);
    fakeBusinessForReconciliationTest([businessRowForReconciliationTest($first), businessRowForReconciliationTest($second)], ['GHS' => '200.00']);

    $reconciliation = reconcileThisMonthForTest();

    expect($reconciliation->status)->toBe(LedgerReconciliationStatus::Matched)
        ->and($reconciliation->difference_count)->toBe(0)
        ->and($reconciliation->as_of_sequence)->toBe(42)
        ->and($reconciliation->totals['GHS'])->toMatchArray(['journals' => 2, 'total' => '200.00', 'posted_total' => '200.00', 'business_journals' => 2, 'business_ledger_total' => '200.00']);
    Http::assertSent(fn(Request $request): bool => str_starts_with($request->url(), RECONCILIATION_JOURNALS_URL)
        && str_contains($request->url(), 'from=' . now()->startOfMonth()->toDateString())
        && str_contains($request->url(), 'date_basis=requested'));
    Notification::assertNothingSent();
});
test('a journal Business received but no longer lists is missing in Business', function () {
    $posting = sentPostingForReconciliationTest(['status' => LedgerPostingStatus::Received, 'journal_number' => null]);
    fakeBusinessForReconciliationTest([], []);

    $reconciliation = reconcileThisMonthForTest();

    expect($reconciliation->status)->toBe(LedgerReconciliationStatus::Differences)
        ->and($reconciliation->differences[0])->toMatchArray(['type' => 'missing_in_business', 'external_id' => $posting->external_id, 'flow_ledger_amount' => '100.00']);
});
test('a journal only Business holds is unknown to flow-ledger', function () {
    $stranger = LedgerPosting::factory()->make(['external_id' => 'flow-ledger:posting:' . Str::uuid()]);
    fakeBusinessForReconciliationTest([businessRowForReconciliationTest($stranger, ['debit_total' => '75.00'])], ['GHS' => '75.00']);

    $reconciliation = reconcileThisMonthForTest();

    expect(collect($reconciliation->differences)->firstWhere('type', 'unknown_to_flow_ledger'))
        ->toMatchArray(['external_id' => $stranger->external_id, 'business_amount' => '75.00'])
        ->and($reconciliation->totals['GHS']['business_total'])->toBe('75.00');
});
test('a journal Business holds with a different amount is flagged', function () {
    $posting = sentPostingForReconciliationTest();
    fakeBusinessForReconciliationTest([businessRowForReconciliationTest($posting, ['debit_total' => '90.00'])], ['GHS' => '100.00']);

    $reconciliation = reconcileThisMonthForTest();

    expect($reconciliation->differences)->toHaveCount(1)
        ->and($reconciliation->differences[0])->toMatchArray(['type' => 'amounts_differ', 'flow_ledger_amount' => '100.00', 'business_amount' => '90.00']);
});
test('a posted total that differs from the ledger of a Business that cannot say per account is flagged', function () {
    $posting = sentPostingForReconciliationTest();
    fakeBusinessForReconciliationTest([businessRowForReconciliationTest($posting)], ['GHS' => '60.00']);

    $reconciliation = reconcileThisMonthForTest();

    expect($reconciliation->differences)->toHaveCount(1)
        ->and($reconciliation->differences[0])->toMatchArray(['type' => 'ledger_totals_differ', 'currency' => 'GHS', 'flow_ledger_amount' => '100.00', 'business_amount' => '60.00']);
});
test('each account flow-ledger posted to agrees with Business when both sides posted the same debits and credits', function () {
    AccountingAccountMapping::factory()->create(['business_account_id' => RECONCILIATION_ADVANCES_ACCOUNT, 'business_account_code' => '1150', 'business_account_name' => 'Staff Advances']);
    $first = sentPostingForReconciliationTest();
    $second = sentPostingForReconciliationTest(['journal_number' => 'JE-000042']);
    fakeBusinessForReconciliationTest([businessRowForReconciliationTest($first), businessRowForReconciliationTest($second)], ['GHS' => '200.00'], [
        businessAccountForReconciliationTest(RECONCILIATION_ADVANCES_ACCOUNT, '1150', '200.00', '0.00'),
        businessAccountForReconciliationTest(RECONCILIATION_CASH_ACCOUNT, '1111', '0.00', '200.00'),
    ]);

    $reconciliation = reconcileThisMonthForTest();

    expect($reconciliation->status)->toBe(LedgerReconciliationStatus::Matched)
        ->and($reconciliation->account_totals)->toBe([
            // No longer mapped, so named by Business's code.
            ['currency' => 'GHS', 'account_id' => RECONCILIATION_CASH_ACCOUNT, 'account' => '1111', 'debit_total' => '0.00', 'credit_total' => '200.00', 'business_debit_total' => '0.00', 'business_credit_total' => '200.00'],
            ['currency' => 'GHS', 'account_id' => RECONCILIATION_ADVANCES_ACCOUNT, 'account' => '1150 · Staff Advances', 'debit_total' => '200.00', 'credit_total' => '0.00', 'business_debit_total' => '200.00', 'business_credit_total' => '0.00'],
        ]);
});
test('an account whose debits or credits differ from Business is flagged instead of the whole currency', function () {
    AccountingAccountMapping::factory()->create(['business_account_id' => RECONCILIATION_CASH_ACCOUNT, 'business_account_code' => '1111', 'business_account_name' => 'Petty Cash – Head Office']);
    $posting = sentPostingForReconciliationTest();
    fakeBusinessForReconciliationTest([businessRowForReconciliationTest($posting)], ['GHS' => '60.00'], [
        businessAccountForReconciliationTest(RECONCILIATION_ADVANCES_ACCOUNT, '1150', '100.00', '0.00'),
        businessAccountForReconciliationTest(RECONCILIATION_CASH_ACCOUNT, '1111', '0.00', '60.00'),
    ]);

    $reconciliation = reconcileThisMonthForTest();

    expect($reconciliation->differences)->toHaveCount(1)
        ->and($reconciliation->differences[0])->toMatchArray([
            'type' => 'account_totals_differ',
            'account' => '1111 · Petty Cash – Head Office',
            'currency' => 'GHS',
            'flow_ledger_amount' => '-100.00',
            'business_amount' => '-60.00',
        ]);
});
test('an account only Business posted flow-ledger journals to is flagged', function () {
    $posting = sentPostingForReconciliationTest();
    fakeBusinessForReconciliationTest([businessRowForReconciliationTest($posting)], ['GHS' => '100.00'], [
        businessAccountForReconciliationTest(RECONCILIATION_ADVANCES_ACCOUNT, '1150', '100.00', '0.00'),
        businessAccountForReconciliationTest(RECONCILIATION_CASH_ACCOUNT, '1111', '0.00', '75.00'),
        businessAccountForReconciliationTest(2999, '6990', '0.00', '25.00'),
    ]);

    $reconciliation = reconcileThisMonthForTest();

    expect(collect($reconciliation->differences)->pluck('account')->all())->toBe(['1111', '6990'])
        ->and(collect($reconciliation->account_totals)->firstWhere('account_id', 2999))
        ->toMatchArray(['debit_total' => '0.00', 'credit_total' => '0.00', 'business_credit_total' => '25.00']);
});
test('journals not yet posted add nothing to the accounts, and a reversed one still counts as Business posted it', function () {
    $reversed = sentPostingForReconciliationTest(['status' => LedgerPostingStatus::Reversed]);
    sentPostingForReconciliationTest(['status' => LedgerPostingStatus::Received, 'journal_number' => null]);
    fakeBusinessForReconciliationTest([businessRowForReconciliationTest($reversed)], ['GHS' => '100.00'], [
        businessAccountForReconciliationTest(RECONCILIATION_ADVANCES_ACCOUNT, '1150', '100.00', '0.00'),
        businessAccountForReconciliationTest(RECONCILIATION_CASH_ACCOUNT, '1111', '0.00', '100.00'),
    ]);

    $reconciliation = reconcileThisMonthForTest();

    expect(collect($reconciliation->differences)->pluck('type')->all())->toBe(['missing_in_business'])
        ->and(collect($reconciliation->account_totals)->pluck('debit_total')->all())->toBe(['0.00', '100.00']);
});
test('a status the change feed missed is brought up to date', function () {
    $posting = sentPostingForReconciliationTest(['status' => LedgerPostingStatus::Received, 'journal_number' => null]);
    fakeBusinessForReconciliationTest([businessRowForReconciliationTest($posting, ['journal' => ['number' => 'JE-000077']])], ['GHS' => '100.00']);

    $reconciliation = reconcileThisMonthForTest();

    expect($reconciliation->status)->toBe(LedgerReconciliationStatus::Matched)
        ->and($reconciliation->corrected_count)->toBe(1)
        ->and($posting->refresh()->status)->toBe(LedgerPostingStatus::Posted)
        ->and($posting->journal_number)->toBe('JE-000077');
});
test('a journal Business holds that flow-ledger never heard back about takes its receipt', function () {
    $posting = LedgerPosting::factory()->create(['attempts' => 1]);
    $receiptId = (string) Str::uuid();
    fakeBusinessForReconciliationTest([businessRowForReconciliationTest($posting, ['receipt_id' => $receiptId])], ['GHS' => '100.00']);

    $reconciliation = reconcileThisMonthForTest();

    expect($posting->refresh()->receipt_id)->toBe($receiptId)
        ->and($posting->status)->toBe(LedgerPostingStatus::Posted)
        ->and($reconciliation->corrected_count)->toBe(1)
        ->and($reconciliation->unsent_count)->toBe(0);
});
test('journals not sent yet are counted, not flagged', function () {
    LedgerPosting::factory()->create();
    LedgerPosting::factory()->create(['status' => LedgerPostingStatus::AwaitingMapping]);
    fakeBusinessForReconciliationTest([], []);

    $reconciliation = reconcileThisMonthForTest();

    expect($reconciliation->status)->toBe(LedgerReconciliationStatus::Matched)
        ->and($reconciliation->unsent_count)->toBe(2);
});
test('a cash movement since go-live with no journal is listed as never sent', function () {
    $unsent = manualReceiptForReconciliationTest(today()->toDateString());
    $sent = manualReceiptForReconciliationTest(today()->toDateString());
    $posting = sentPostingForReconciliationTest(['sourceable_type' => $sent->getMorphClass(), 'sourceable_id' => $sent->id]);
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => true, 'base_url' => RECONCILIATION_BUSINESS_URL, 'live_from' => today()->toDateString()]);
    manualReceiptForReconciliationTest(today()->subDay()->toDateString());
    fakeBusinessForReconciliationTest([businessRowForReconciliationTest($posting)], ['GHS' => '100.00']);

    $reconciliation = reconcileThisMonthForTest();

    expect($reconciliation->differences)->toHaveCount(1)
        ->and($reconciliation->differences[0])->toMatchArray(['type' => 'never_sent', 'cashbook_entry_id' => $unsent->id, 'flow_ledger_amount' => '250.00']);
})->skip(fn(): bool => today()->day === 1, 'The day before go-live must fall in the same month.');
test('every page of Business journals is read', function () {
    $first = sentPostingForReconciliationTest();
    $second = sentPostingForReconciliationTest(['journal_number' => 'JE-000042']);
    Http::fake([
        'https://iam.example.com/oauth/token' => Http::response(['access_token' => 'journals-token', 'token_type' => 'Bearer', 'expires_in' => 3600]),
        RECONCILIATION_JOURNALS_URL . '*' => fn(Request $request) => str_contains($request->url(), 'after=0')
            ? Http::response(['data' => [businessRowForReconciliationTest($first)], 'next_cursor' => 1, 'has_more' => true])
            : Http::response(['data' => [businessRowForReconciliationTest($second)], 'next_cursor' => 2, 'has_more' => false]),
        RECONCILIATION_TOTALS_URL . '*' => Http::response(['data' => ['as_of_sequence' => 9, 'ledger_totals' => [['currency' => 'GHS', 'debit_total' => '200.00']]]]),
    ]);

    expect(reconcileThisMonthForTest()->status)->toBe(LedgerReconciliationStatus::Matched);
    Http::assertSent(fn(Request $request): bool => str_contains($request->url(), 'after=1'));
});
test('a Business that cannot be read leaves the month failed without throwing', function () {
    Exceptions::fake();
    sentPostingForReconciliationTest();
    Http::fake([
        'https://iam.example.com/oauth/token' => Http::response(['access_token' => 'journals-token', 'token_type' => 'Bearer', 'expires_in' => 3600]),
        RECONCILIATION_JOURNALS_URL . '*' => Http::response([], 503),
    ]);

    $reconciliation = reconcileThisMonthForTest();

    expect($reconciliation->status)->toBe(LedgerReconciliationStatus::Failed)
        ->and($reconciliation->error)->not->toBeNull()
        ->and($reconciliation->differences)->toBe([]);
    Exceptions::assertReported(RuntimeException::class);
    Notification::assertNothingSent();
});
test('nothing is reconciled or asked of Business while the integration is off', function () {
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => false, 'base_url' => RECONCILIATION_BUSINESS_URL, 'live_from' => null]);

    expect(reconcileThisMonthForTest())->toBeNull()
        ->and(LedgerReconciliation::query()->count())->toBe(0);
    Http::assertNothingSent();
});
test('nothing is reconciled once a landlord has withdrawn the integration', function () {
    Feature::for($this->tenant)->deactivate(AccountingIntegration::class);

    expect(reconcileThisMonthForTest())->toBeNull();
    Http::assertNothingSent();
});
test('the people who manage the integration are emailed once for each new set of differences', function () {
    $bystander = User::factory()->create();
    $posting = sentPostingForReconciliationTest();
    fakeBusinessForReconciliationTest([], []);

    reconcileThisMonthForTest();
    reconcileThisMonthForTest();

    Notification::assertSentTo($this->user, LedgerReconciliationDifferencesNotification::class, fn(LedgerReconciliationDifferencesNotification $notification): bool => $notification->differences === 2);
    Notification::assertSentToTimes($this->user, LedgerReconciliationDifferencesNotification::class, 1);
    Notification::assertNotSentTo($bystander, LedgerReconciliationDifferencesNotification::class);

    LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Posted, 'receipt_id' => (string) Str::uuid()]);
    reconcileThisMonthForTest();

    Notification::assertSentToTimes($this->user, LedgerReconciliationDifferencesNotification::class, 2);
    expect($posting->exists)->toBeTrue();
});
test('a month that matches again clears what people were told, so a returning difference is told again', function () {
    $posting = sentPostingForReconciliationTest();
    $rows = [];
    $ledger = [];
    Http::fake([
        'https://iam.example.com/oauth/token' => Http::response(['access_token' => 'journals-token', 'token_type' => 'Bearer', 'expires_in' => 3600]),
        RECONCILIATION_JOURNALS_URL . '*' => function () use (&$rows) {
            return Http::response(['data' => $rows, 'next_cursor' => count($rows), 'has_more' => false]);
        },
        RECONCILIATION_TOTALS_URL . '*' => function () use (&$ledger) {
            return Http::response(['data' => ['as_of_sequence' => 1, 'ledger_totals' => $ledger]]);
        },
    ]);
    expect(reconcileThisMonthForTest()->notified_fingerprint)->not->toBeNull();

    $rows = [businessRowForReconciliationTest($posting)];
    $ledger = [['currency' => 'GHS', 'debit_total' => '100.00']];

    expect(reconcileThisMonthForTest()->notified_fingerprint)->toBeNull();
});
test('the nightly command reconciles this month and last', function () {
    fakeBusinessForReconciliationTest([], []);

    $this->artisan('accounting:reconcile', ['--tenants' => [$this->tenant->id]])->assertSuccessful();

    expect(LedgerReconciliation::query()->orderBy('period')->get()->map(fn(LedgerReconciliation $reconciliation): string => $reconciliation->period->format('Y-m'))->all())
        ->toBe([now()->startOfMonth()->subMonth()->format('Y-m'), now()->format('Y-m')]);
});
test('the command reconciles one month when asked', function () {
    fakeBusinessForReconciliationTest([], []);

    $this->artisan('accounting:reconcile', ['--tenants' => [$this->tenant->id], '--month' => '2026-10'])->assertSuccessful();

    expect(LedgerReconciliation::query()->sole()->period->toDateString())->toBe('2026-10-01');
    Http::assertSent(fn(Request $request): bool => str_contains($request->url(), 'from=2026-10-01') && str_contains($request->url(), 'to=2026-10-31'));
});
test('the command refuses a month it cannot read', function () {
    $this->artisan('accounting:reconcile', ['--tenants' => [$this->tenant->id], '--month' => 'October'])->assertFailed();
});
