<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\LedgerAccountRole;
use App\Enums\Tenant\LedgerPostingKind;
use App\Enums\Tenant\LedgerPostingStatus;
use App\Features\AccountingIntegration;
use App\Jobs\SendLedgerPostingToAccounting;
use App\Models\Tenant\AccountingAccountMapping;
use App\Models\Tenant\CostCode;
use App\Models\Tenant\LedgerPosting;
use App\Services\LedgerDeliveryService;
use App\Services\SettingsService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Pennant\Feature;

const LEDGER_DELIVERY_TOKEN_URL = 'https://iam.example.com/oauth/token';
const LEDGER_DELIVERY_BUSINESS_URL = 'https://acme.business.example.com';
const LEDGER_DELIVERY_JOURNALS_URL = LEDGER_DELIVERY_BUSINESS_URL . '/api/v1/external-journals/journals';

beforeEach(function () {
    config(['cache.default' => 'array']);
    Cache::flush();
    config([
        'accounting-integration.product_slug' => 'biz-soft',
        'accounting-integration.token_url' => LEDGER_DELIVERY_TOKEN_URL,
        'accounting-integration.client_id' => 'flow-ledger-journals',
        'accounting-integration.client_secret' => 'journals-secret',
        'accounting-integration.business_url' => LEDGER_DELIVERY_BUSINESS_URL,
    ]);
    Http::preventStrayRequests();

    $this->idpTenantId = (string) Str::uuid();
    $this->tenant->update(['idp_tenant_id' => $this->idpTenantId]);
    Feature::for($this->tenant)->activate(AccountingIntegration::class);
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => true, 'live_from' => null]);

    AccountingAccountMapping::factory()->create(['role' => LedgerAccountRole::StaffAdvances, 'business_account_id' => 501]);
    AccountingAccountMapping::factory()->create([
        'role' => LedgerAccountRole::BranchCash,
        'mappable_type' => $this->branch->getMorphClass(),
        'mappable_id' => $this->branch->id,
        'business_account_id' => 101,
    ]);
});
afterEach(function () {
    Feature::for($this->tenant)->forget(AccountingIntegration::class);
});

function advancePostingForDeliveryTest(): LedgerPosting
{
    return LedgerPosting::factory()->create([
        'source_snapshot' => [
            'date' => '2026-11-27',
            'currency' => 'GHS',
            'description' => 'Disbursement of payment request #7',
            'reference' => 'Payment request #7',
            'lines' => [
                ['role' => 'staff_advances', 'side' => 'debit', 'amount' => '250.00', 'description' => null],
                ['role' => 'branch_cash', 'branch_id' => test()->branch->id, 'side' => 'credit', 'amount' => '250.00', 'description' => null],
            ],
        ],
    ]);
}
function sendForDeliveryTest(LedgerPosting $posting): LedgerPosting
{
    app(LedgerDeliveryService::class)->send($posting->id);

    return $posting->refresh();
}
/**
 * What Business answers for a submission: the receipt, echoing the hash of the journal it received.
 *
 * @param Request $request
 * @param string $status
 * @param array<string, mixed> $extra
 *
 * @return array<string, mixed>
 */
function businessReceiptForDeliveryTest(Request $request, string $status = 'received', array $extra = []): array
{
    return ['data' => [
        'receipt_id' => (string) Str::uuid(),
        'external_id' => $request['external_id'],
        'status' => $status,
        'submission_hash' => hash('sha256', json_encode(normalisedSubmissionForDeliveryTest($request->data()), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
        'error' => null,
        ...$extra,
    ]];
}
/**
 * The submission as Business normalises it before hashing: its own field order, whatever order the JSON arrived in.
 *
 * @param array<string, mixed> $data
 *
 * @return array<string, mixed>
 */
function normalisedSubmissionForDeliveryTest(array $data): array
{
    $submission = [];
    foreach (['external_id', 'kind', 'related_external_id', 'source_transaction_date', 'accounting_date', 'currency', 'description', 'reference'] as $key) {
        $submission[$key] = $data[$key] ?? null;
    }
    $submission['lines'] = array_map(fn(array $line): array => [
        'account_id' => $line['account_id'],
        'side' => $line['side'],
        'amount' => $line['amount'],
        'description' => $line['description'] ?? null,
        'project_code' => $line['project_code'] ?? null,
        'cost_center_code' => $line['cost_center_code'] ?? null,
    ], $data['lines']);

    return $submission;
}
function fakeTokenForDeliveryTest(): array
{
    return [LEDGER_DELIVERY_TOKEN_URL => Http::response(['access_token' => 'journals-token', 'token_type' => 'Bearer', 'expires_in' => 3600])];
}
test('a journal is resolved to Business accounts, frozen and submitted with a tenant-scoped token', function () {
    Http::fake([
        ...fakeTokenForDeliveryTest(),
        LEDGER_DELIVERY_JOURNALS_URL => fn(Request $request) => Http::response(businessReceiptForDeliveryTest($request), 202),
    ]);
    $posting = advancePostingForDeliveryTest();

    $posting = sendForDeliveryTest($posting);

    expect($posting->status)->toBe(LedgerPostingStatus::Received)
        ->and(Str::isUuid((string) $posting->receipt_id))->toBeTrue()
        ->and($posting->attempts)->toBe(1)
        ->and($posting->next_attempt_at)->toBeNull()
        ->and($posting->destination)->toBe(['base_url' => LEDGER_DELIVERY_BUSINESS_URL, 'resource' => "biz-soft|{$this->idpTenantId}", 'client_id' => 'flow-ledger-journals'])
        ->and($posting->payload)->toEqual([
            'external_id' => $posting->external_id,
            'kind' => 'entry',
            'related_external_id' => null,
            'source_transaction_date' => '2026-11-27',
            'accounting_date' => '2026-11-27',
            'currency' => 'GHS',
            'description' => 'Disbursement of payment request #7',
            'reference' => 'Payment request #7',
            'lines' => [
                ['account_id' => 501, 'side' => 'debit', 'amount' => '250.00', 'description' => null, 'project_code' => null, 'cost_center_code' => null],
                ['account_id' => 101, 'side' => 'credit', 'amount' => '250.00', 'description' => null, 'project_code' => null, 'cost_center_code' => null],
            ],
        ]);
    Http::assertSent(fn(Request $request): bool => $request->url() === LEDGER_DELIVERY_TOKEN_URL
        && $request['grant_type'] === 'client_credentials'
        && $request['client_id'] === 'flow-ledger-journals'
        && $request['client_secret'] === 'journals-secret'
        && $request['resource'] === "biz-soft|{$this->idpTenantId}");
    Http::assertSent(fn(Request $request): bool => $request->url() === LEDGER_DELIVERY_JOURNALS_URL
        && $request->hasHeader('Authorization', 'Bearer journals-token')
        && normalisedSubmissionForDeliveryTest($request->data()) === normalisedSubmissionForDeliveryTest($posting->payload));
});
test('a duplicate that Business has already posted takes its journal number', function () {
    Http::fake([
        ...fakeTokenForDeliveryTest(),
        LEDGER_DELIVERY_JOURNALS_URL => fn(Request $request) => Http::response(businessReceiptForDeliveryTest($request, 'posted', [
            'duplicate' => true,
            'posted_at' => '2026-11-27T12:00:01.000000Z',
            'journal' => ['id' => 123, 'number' => 'JE-000123', 'status' => 'posted'],
        ]), 200),
    ]);

    $posting = sendForDeliveryTest(advancePostingForDeliveryTest());

    expect($posting->status)->toBe(LedgerPostingStatus::Posted)
        ->and($posting->journal_number)->toBe('JE-000123')
        ->and($posting->posted_at?->toIso8601String())->toBe('2026-11-27T12:00:01+00:00');
});
test('a receipt that does not match the journal sent is treated as a conflict', function () {
    Http::fake([
        ...fakeTokenForDeliveryTest(),
        LEDGER_DELIVERY_JOURNALS_URL => fn(Request $request) => Http::response(businessReceiptForDeliveryTest($request, extra: ['submission_hash' => str_repeat('0', 64)]), 202),
    ]);

    $posting = sendForDeliveryTest(advancePostingForDeliveryTest());

    expect($posting->status)->toBe(LedgerPostingStatus::Conflict)
        ->and($posting->receipt_id)->toBeNull()
        ->and($posting->next_attempt_at)->toBeNull();
});
test('Business refusing the journal outright stops it for a person to review', function (int $httpStatus, LedgerPostingStatus $expected, string $error) {
    Http::fake([
        ...fakeTokenForDeliveryTest(),
        LEDGER_DELIVERY_JOURNALS_URL => Http::response(['message' => 'The currency field is invalid.'], $httpStatus),
    ]);

    $posting = sendForDeliveryTest(advancePostingForDeliveryTest());

    expect($posting->status)->toBe($expected)
        ->and($posting->last_error)->toBe($error)
        ->and($posting->next_attempt_at)->toBeNull();
})->with([
    'a different journal under the same id' => [409, LedgerPostingStatus::Conflict, 'Business already holds a different journal under this ID.'],
    'an invalid journal' => [422, LedgerPostingStatus::Invalid, 'The currency field is invalid.'],
]);
test('a rejected token is replaced once and the journal sent again', function () {
    Http::fake([
        LEDGER_DELIVERY_TOKEN_URL => Http::sequence()
            ->push(['access_token' => 'expired-token', 'token_type' => 'Bearer', 'expires_in' => 3600])
            ->push(['access_token' => 'fresh-token', 'token_type' => 'Bearer', 'expires_in' => 3600]),
        LEDGER_DELIVERY_JOURNALS_URL => fn(Request $request) => $request->hasHeader('Authorization', 'Bearer fresh-token')
            ? Http::response(businessReceiptForDeliveryTest($request), 202)
            : Http::response([], 401),
    ]);

    $posting = sendForDeliveryTest(advancePostingForDeliveryTest());

    expect($posting->status)->toBe(LedgerPostingStatus::Received);
    Http::assertSentCount(4);
});
test('a failed send is retried later with exactly the same journal', function () {
    Http::fake([
        ...fakeTokenForDeliveryTest(),
        LEDGER_DELIVERY_JOURNALS_URL => function (Request $request) {
            static $calls = 0;

            return ++$calls === 1 ? Http::response([], 503) : Http::response(businessReceiptForDeliveryTest($request), 202);
        },
    ]);
    $posting = sendForDeliveryTest(advancePostingForDeliveryTest());

    expect($posting->status)->toBe(LedgerPostingStatus::Pending)
        ->and($posting->last_error)->toContain('HTTP 503')
        ->and($posting->next_attempt_at?->isFuture())->toBeTrue();

    $this->travelTo(now()->addHour());
    $posting = sendForDeliveryTest($posting);

    expect($posting->status)->toBe(LedgerPostingStatus::Received)
        ->and($posting->attempts)->toBe(2);
    $bodies = Http::recorded(fn(Request $request): bool => $request->url() === LEDGER_DELIVERY_JOURNALS_URL)->map(fn(array $pair): string => $pair[0]->body())->values();
    expect($bodies)->toHaveCount(2)
        ->and($bodies[0])->toBe($bodies[1]);
});
test('an unreachable Business leaves the journal to be retried', function () {
    Http::fake([
        ...fakeTokenForDeliveryTest(),
        LEDGER_DELIVERY_JOURNALS_URL => fn() => throw new ConnectionException('Connection refused'),
    ]);

    $posting = sendForDeliveryTest(advancePostingForDeliveryTest());

    expect($posting->status)->toBe(LedgerPostingStatus::Pending)
        ->and($posting->last_error)->toContain('could not be reached')
        ->and($posting->next_attempt_at?->isFuture())->toBeTrue();
});
test('a journal waits while any of its accounts has no Business account picked', function () {
    $costCode = CostCode::factory()->create(['code' => 'FUEL']);
    $posting = LedgerPosting::factory()->create(['source_snapshot' => [
        'date' => '2026-11-27',
        'currency' => 'GHS',
        'description' => 'Disbursement of payment request #8',
        'reference' => null,
        'lines' => [
            ['role' => 'expense', 'cost_code_id' => $costCode->id, 'side' => 'debit', 'amount' => '40.00', 'description' => 'FUEL Fuel'],
            ['role' => 'branch_cash', 'branch_id' => $this->branch->id, 'side' => 'credit', 'amount' => '40.00', 'description' => null],
        ],
    ]]);

    $posting = sendForDeliveryTest($posting);

    expect($posting->status)->toBe(LedgerPostingStatus::AwaitingMapping)
        ->and($posting->last_error)->toBe('No Business account picked for expense under cost code FUEL.')
        ->and($posting->payload)->toBeNull()
        ->and($posting->attempts)->toBe(0);
    Http::assertNothingSent();
});
test('nothing is sent while the integration is switched off', function () {
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => false, 'live_from' => null]);

    $posting = sendForDeliveryTest(advancePostingForDeliveryTest());

    expect($posting->status)->toBe(LedgerPostingStatus::Pending)
        ->and($posting->last_error)->toContain('switched off');
    Http::assertNothingSent();
});
test('no token is requested while no Business address is configured', function () {
    config(['accounting-integration.business_url' => '']);

    $posting = sendForDeliveryTest(advancePostingForDeliveryTest());

    expect($posting->payload)->toBeNull()
        ->and($posting->last_error)->toContain('not configured');
    Http::assertNothingSent();
});
test('a journal frozen to a tenant\'s old Business address is sent to the central address for the same organisation', function () {
    $reachable = false;
    Http::fake([
        ...fakeTokenForDeliveryTest(),
        LEDGER_DELIVERY_JOURNALS_URL => function (Request $request) use (&$reachable) {
            if (! $reachable) {
                throw new ConnectionException('Business is down');
            }

            return Http::response(businessReceiptForDeliveryTest($request), 202);
        },
    ]);
    $posting = sendForDeliveryTest(advancePostingForDeliveryTest());
    $posting->forceFill(['destination' => array_replace($posting->destination, ['base_url' => 'https://acme-old.business.example.com']), 'next_attempt_at' => now()])->save();
    $reachable = true;

    $posting = sendForDeliveryTest($posting);

    expect($posting->receipt_id)->not->toBeNull()
        ->and($posting->destination['base_url'])->toBe(LEDGER_DELIVERY_BUSINESS_URL)
        ->and($posting->destination['resource'])->toBe("biz-soft|{$this->idpTenantId}");
    Http::assertNotSent(fn(Request $request): bool => str_contains($request->url(), 'acme-old'));
});
test('nothing leaves the demo organisation', function () {
    $this->tenant->setAttribute('is_demo', true);
    $this->tenant->save();

    $posting = sendForDeliveryTest(advancePostingForDeliveryTest());

    expect($posting->payload)->toBeNull();
    Http::assertNothingSent();
});
test('a reversal waits for its original to reach Business, then sends the original lines inverted', function () {
    Http::fake([
        ...fakeTokenForDeliveryTest(),
        LEDGER_DELIVERY_JOURNALS_URL => fn(Request $request) => Http::response(businessReceiptForDeliveryTest($request), 202),
    ]);
    $original = advancePostingForDeliveryTest();
    $reversal = LedgerPosting::factory()->create([
        'external_id' => "{$original->external_id}:reversal",
        'kind' => LedgerPostingKind::Reversal,
        'reverses_posting_id' => $original->id,
        'source_snapshot' => ['date' => '2026-11-28', 'description' => 'Reversal of Disbursement of payment request #7'] + $original->source_snapshot,
    ]);

    expect(sendForDeliveryTest($reversal)->last_error)->toBe('Waiting for the original journal to reach Business.');
    Http::assertNothingSent();

    sendForDeliveryTest($original);
    $reversal = sendForDeliveryTest($reversal);

    expect($reversal->status)->toBe(LedgerPostingStatus::Received)
        ->and($reversal->payload['kind'])->toBe('reversal')
        ->and($reversal->payload['related_external_id'])->toBe($original->external_id)
        ->and($reversal->payload['accounting_date'])->toBe('2026-11-28')
        ->and(array_map(fn(array $line): array => [$line['account_id'], $line['side']], $reversal->payload['lines']))->toBe([[501, 'credit'], [101, 'debit']]);
});
test('a reversal of a journal that never reached the ledger is not sent', function () {
    $original = advancePostingForDeliveryTest();
    $original->update(['status' => LedgerPostingStatus::Invalid]);
    $reversal = LedgerPosting::factory()->create([
        'external_id' => "{$original->external_id}:reversal",
        'kind' => LedgerPostingKind::Reversal,
        'reverses_posting_id' => $original->id,
    ]);

    $reversal = sendForDeliveryTest($reversal);

    expect($reversal->status)->toBe(LedgerPostingStatus::Invalid)
        ->and($reversal->next_attempt_at)->toBeNull();
    Http::assertNothingSent();
});
test('the queued job sends the journal within its tenant', function () {
    Http::fake([
        ...fakeTokenForDeliveryTest(),
        LEDGER_DELIVERY_JOURNALS_URL => fn(Request $request) => Http::response(businessReceiptForDeliveryTest($request), 202),
    ]);
    $posting = advancePostingForDeliveryTest();

    (new SendLedgerPostingToAccounting($this->tenant->id, $posting->id))->handle(app(LedgerDeliveryService::class));

    expect($posting->refresh()->status)->toBe(LedgerPostingStatus::Received);
});
test('the queued job sends nothing for a suspended tenant', function () {
    $this->tenant->update(['is_suspended' => true]);
    $posting = advancePostingForDeliveryTest();

    (new SendLedgerPostingToAccounting($this->tenant->id, $posting->id))->handle(app(LedgerDeliveryService::class));

    expect($posting->refresh()->attempts)->toBe(0);
    Http::assertNothingSent();
});
