<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\LedgerPostingStatus;
use App\Features\AccountingIntegration;
use App\Jobs\SendLedgerPostingToAccounting;
use App\Models\Tenant\LedgerPosting;
use App\Services\LedgerStatusSyncService;
use App\Services\SettingsService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Laravel\Pennant\Feature;

const LEDGER_SYNC_BUSINESS_URL = 'https://acme.business.example.com';
const LEDGER_SYNC_CHANGES_URL = LEDGER_SYNC_BUSINESS_URL . '/api/v1/external-journals/changes';

beforeEach(function () {
    config(['cache.default' => 'array']);
    Cache::flush();
    config([
        'accounting-integration.token_url' => 'https://iam.example.com/oauth/token',
        'accounting-integration.client_id' => 'flow-ledger-journals',
        'accounting-integration.client_secret' => 'journals-secret',
        'accounting-integration.allowed_hosts' => ['acme.business.example.com', 'other.business.example.com'],
        'accounting-integration.block_private_addresses' => false,
    ]);
    Http::preventStrayRequests();

    $this->tenant->update(['idp_tenant_id' => (string) Str::uuid()]);
    Feature::for($this->tenant)->activate(AccountingIntegration::class);
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => true, 'base_url' => LEDGER_SYNC_BUSINESS_URL, 'live_from' => null]);
});
afterEach(function () {
    Feature::for($this->tenant)->forget(AccountingIntegration::class);
});

/**
 * @param int $sequence
 * @param LedgerPosting $posting
 * @param array<string, mixed> $entry
 *
 * @return array<string, mixed>
 */
function changeForSyncTest(int $sequence, LedgerPosting $posting, array $entry): array
{
    return ['sequence' => $sequence, 'type' => $entry['status'], 'occurred_at' => now()->toIso8601String(), 'data' => [
        'entry' => ['external_id' => $posting->external_id, 'receipt_id' => (string) Str::uuid(), 'error' => null, 'journal' => null, ...$entry],
        'metadata' => [],
    ]];
}
/** @return array<string, string> */
function queryOfSyncTest(Request $request): array
{
    parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

    return $query;
}
function tokenForSyncTest(): array
{
    return ['https://iam.example.com/oauth/token' => Http::response(['access_token' => 'journals-token', 'token_type' => 'Bearer', 'expires_in' => 3600])];
}
test('the change feed is read page by page up to a fixed watermark and each status applied', function () {
    $posted = LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Received]);
    $blocked = LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Received]);
    Http::fake([
        ...tokenForSyncTest(),
        LEDGER_SYNC_CHANGES_URL . '*' => fn(Request $request) => queryOfSyncTest($request)['after'] === '0'
                ? Http::response(['data' => [changeForSyncTest(1, $posted, ['status' => 'posted', 'posted_at' => '2026-11-28T09:00:00Z', 'journal' => ['number' => 'JE-000041']])], 'next_cursor' => 1, 'through' => 3, 'has_more' => true])
                : Http::response(['data' => [
                    changeForSyncTest(2, $blocked, ['status' => 'blocked', 'error' => ['code' => 'accounting_period_unavailable', 'message' => 'The period is closed.']]),
                    changeForSyncTest(3, LedgerPosting::factory()->make(), ['status' => 'posted']),
                ], 'next_cursor' => 3, 'through' => 3, 'has_more' => false]),
    ]);

    $updated = app(LedgerStatusSyncService::class)->sync();

    expect($updated)->toBe(2)
        ->and($posted->refresh()->status)->toBe(LedgerPostingStatus::Posted)
        ->and($posted->journal_number)->toBe('JE-000041')
        ->and($blocked->refresh()->status)->toBe(LedgerPostingStatus::Blocked)
        ->and($blocked->error_code)->toBe('accounting_period_unavailable')
        ->and($blocked->last_error)->toBe('The period is closed.')
        ->and(app(SettingsService::class)->getAccountingChangesCursor()['cursor'])->toBe(3);
    Http::assertSent(fn(Request $request): bool => str_starts_with($request->url(), LEDGER_SYNC_CHANGES_URL) && queryOfSyncTest($request) === ['after' => '1', 'through' => '3', 'per_page' => '100']);
});
test('the next sync starts from the saved cursor with a new watermark', function () {
    Http::fake([
        ...tokenForSyncTest(),
        LEDGER_SYNC_CHANGES_URL . '*' => Http::response(['data' => [], 'next_cursor' => 7, 'through' => 7, 'has_more' => false]),
    ]);
    app(LedgerStatusSyncService::class)->sync();

    app(LedgerStatusSyncService::class)->sync();

    Http::assertSent(fn(Request $request): bool => str_starts_with($request->url(), LEDGER_SYNC_CHANGES_URL) && queryOfSyncTest($request) === ['after' => '7', 'per_page' => '100']);
});
test('a cursor saved for another Business organisation is not reused', function () {
    Http::fake([
        ...tokenForSyncTest(),
        '*/api/v1/external-journals/changes*' => Http::response(['data' => [], 'next_cursor' => 9, 'through' => 9, 'has_more' => false]),
    ]);
    app(LedgerStatusSyncService::class)->sync();
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => true, 'base_url' => 'https://other.business.example.com', 'live_from' => null]);

    app(LedgerStatusSyncService::class)->sync();

    Http::assertSent(fn(Request $request): bool => str_starts_with($request->url(), 'https://other.business.example.com') && queryOfSyncTest($request)['after'] === '0');
});
test('a change feed that fails is reported rather than skipped', function () {
    Http::fake([
        ...tokenForSyncTest(),
        LEDGER_SYNC_CHANGES_URL . '*' => Http::response([], 503),
    ]);

    expect(fn() => app(LedgerStatusSyncService::class)->sync())->toThrow(RuntimeException::class, 'HTTP 503');
});
test('nothing is read while the integration is switched off', function () {
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => false, 'base_url' => LEDGER_SYNC_BUSINESS_URL, 'live_from' => null]);

    expect(app(LedgerStatusSyncService::class)->sync())->toBe(0);
    Http::assertNothingSent();
});
test('recovery queues the journals that are due and leaves the rest', function () {
    config(['accounting-integration.queue_connection' => 'redis']);
    Queue::fake();
    $due = LedgerPosting::factory()->create();
    $waitingOnMapping = LedgerPosting::factory()->create(['status' => LedgerPostingStatus::AwaitingMapping, 'next_attempt_at' => now()->subMinute()]);
    LedgerPosting::factory()->create(['next_attempt_at' => now()->addMinutes(5)]);
    LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Received, 'receipt_id' => (string) Str::uuid()]);
    LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Conflict]);

    $this->artisan('accounting:recover', ['--tenants' => [$this->tenant->id]])->assertSuccessful();

    Queue::assertPushed(SendLedgerPostingToAccounting::class, 2);
    Queue::assertPushed(SendLedgerPostingToAccounting::class, fn(SendLedgerPostingToAccounting $job): bool => $job->postingId === $due->id && $job->tenantId === $this->tenant->id);
    Queue::assertPushed(SendLedgerPostingToAccounting::class, fn(SendLedgerPostingToAccounting $job): bool => $job->postingId === $waitingOnMapping->id);
});
test('recovery queues nothing for a tenant with the integration off', function () {
    config(['accounting-integration.queue_connection' => 'redis']);
    Queue::fake();
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => false, 'base_url' => LEDGER_SYNC_BUSINESS_URL, 'live_from' => null]);
    LedgerPosting::factory()->create();

    $this->artisan('accounting:recover', ['--tenants' => [$this->tenant->id]])->assertSuccessful();

    Queue::assertNothingPushed();
});
test('journals are never queued onto a sync queue, where a request would wait on Business', function () {
    config(['accounting-integration.queue_connection' => 'sync']);
    Queue::fake();
    LedgerPosting::factory()->create();

    $this->artisan('accounting:recover', ['--tenants' => [$this->tenant->id]])->assertSuccessful();

    Queue::assertNothingPushed();
});
