<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\LedgerAccountRole;
use App\Enums\Tenant\LedgerPostingStatus;
use App\Enums\Tenant\PermissionKey;
use App\Features\AccountingIntegration;
use App\Models\Tenant\AccountingAccountMapping;
use App\Models\Tenant\CostCode;
use App\Models\Tenant\LedgerPosting;
use App\Services\SettingsService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Pennant\Feature;

const ACCOUNTING_SETTINGS_BUSINESS_URL = 'https://acme.business.example.com';
const ACCOUNTING_SETTINGS_ACCOUNTS_URL = ACCOUNTING_SETTINGS_BUSINESS_URL . '/api/v1/external-journals/accounts';

beforeEach(function () {
    config(['cache.default' => 'array']);
    Cache::flush();
    config([
        'accounting-integration.token_url' => 'https://iam.example.com/oauth/token',
        'accounting-integration.client_id' => 'flow-ledger-journals',
        'accounting-integration.client_secret' => 'journals-secret',
        'accounting-integration.business_url' => ACCOUNTING_SETTINGS_BUSINESS_URL,
    ]);
    Http::preventStrayRequests();
    $this->tenant->update(['idp_tenant_id' => (string) Str::uuid()]);
});
afterEach(function () {
    Feature::for($this->tenant)->forget(AccountingIntegration::class);
});

/**
 * Business's account list: every account open to the integration, filtered by the ids asked for.
 *
 * @param array<int, array{0: string, 1: string}> $accounts code and name by id
 */
function fakeBusinessAccountsForSettingsTest(array $accounts): void
{
    Http::fake([
        'https://iam.example.com/oauth/token' => Http::response(['access_token' => 'journals-token', 'token_type' => 'Bearer', 'expires_in' => 3600]),
        ACCOUNTING_SETTINGS_ACCOUNTS_URL . '*' => function (Request $request) use ($accounts) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            $ids = array_map('intval', (array) ($query['ids'] ?? array_keys($accounts)));

            return Http::response(['data' => array_values(array_map(
                fn(int $id): array => ['id' => $id, 'code' => $accounts[$id][0], 'name' => $accounts[$id][1]],
                array_filter($ids, fn(int $id): bool => isset($accounts[$id])),
            )), 'has_more' => false, 'next_page' => null]);
        },
    ]);
}
/**
 * @param array<string, mixed> $overrides
 *
 * @return array<string, mixed>
 */
function settingsFormForSettingsTest(array $overrides = []): array
{
    return [
        'enabled' => '1',
        'live_from' => '2026-12-01',
        ...$overrides,
    ];
}
test('the page lists every account to pick, with the ones already picked', function () {
    $costCode = CostCode::factory()->create(['code' => 'FUEL', 'name' => 'Fuel and transport']);
    AccountingAccountMapping::factory()->create(['role' => LedgerAccountRole::StaffAdvances, 'business_account_id' => 501, 'business_account_code' => '1450', 'business_account_name' => 'Staff advances']);

    AccountingAccountMapping::factory()->create([
        'role' => LedgerAccountRole::Expense,
        'mappable_type' => $costCode->getMorphClass(),
        'mappable_id' => $costCode->id,
        'business_account_id' => 601,
        'business_account_code' => '6100',
        'business_account_name' => 'Fuel',
    ]);

    $response = $this->actingAs($this->user)->get(route('accounting-integration.edit'))->assertOk();

    $response->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Accounting/Settings')
        ->where('resource', "biz-soft|{$this->tenant->idp_tenant_id}")
        ->where('organisationAccounts', [
            ['role' => 'staff_advances', 'account' => ['id' => 501, 'text' => '1450 — Staff advances']],
            ['role' => 'cash_clearing', 'account' => null],
            ['role' => 'uncoded_expense', 'account' => null],
        ])
        ->where('canViewPostings', true));
    expect(collect($response->inertiaProps('branchAccounts'))->firstWhere('id', $this->branch->id))
        ->toBe(['id' => $this->branch->id, 'label' => $this->branch->name, 'department' => null, 'account' => null])
        ->and(collect($response->inertiaProps('costCodeAccounts'))->firstWhere('id', $costCode->id))
        ->toBe([
            'id' => $costCode->id,
            'label' => 'FUEL · Fuel and transport',
            'department' => $costCode->department?->name,
            'account' => ['id' => 601, 'text' => '6100 — Fuel'],
        ]);
});
test('the page sends the saved connection and how many journals wait for an account', function () {
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => true, 'live_from' => '2026-08-31']);
    LedgerPosting::factory()->count(2)->create(['status' => LedgerPostingStatus::AwaitingMapping]);

    $this->actingAs($this->user)
        ->get(route('accounting-integration.edit'))
        ->assertInertia(fn(Assert $page) => $page
            ->where('enabled', true)
            ->missing('baseUrl')
            ->where('liveFrom', '2026-08-31')
            ->where('waitingOnAccounts', 2));
});
test('the page is hidden once a landlord has withdrawn the integration', function () {
    Feature::for($this->tenant)->deactivate(AccountingIntegration::class);

    $this->actingAs($this->user)->get(route('accounting-integration.edit'))->assertNotFound();
});
test('the page needs the manage accounting integration permission', function () {
    $this->role->revokePermissionTo(PermissionKey::ManageAccountingIntegration->value);

    $this->actingAs($this->user)->get(route('accounting-integration.edit'))->assertForbidden();
    $this->actingAs($this->user)->put(route('accounting-integration.update'), settingsFormForSettingsTest())->assertForbidden();
});
test('saving checks each newly picked account with Business and keeps its code and name', function () {
    $costCode = CostCode::factory()->create();
    fakeBusinessAccountsForSettingsTest([501 => ['1450', 'Staff advances'], 101 => ['1010', 'Petty cash Accra'], 601 => ['6100', 'Fuel']]);

    $this->actingAs($this->user)
        ->put(route('accounting-integration.update'), settingsFormForSettingsTest([
            'accounts' => ['staff_advances' => '501'],
            'branch_accounts' => [$this->branch->id => '101'],
            'cost_code_accounts' => [$costCode->id => '601'],
        ]))
        ->assertRedirect(route('accounting-integration.edit'))
        ->assertSessionHas('success');

    expect(app(SettingsService::class)->getAccountingIntegrationSettings())->toBe(['enabled' => true, 'live_from' => '2026-12-01'])
        ->and(AccountingAccountMapping::query()->where('role', LedgerAccountRole::StaffAdvances)->sole()->business_account_name)->toBe('Staff advances')
        ->and(AccountingAccountMapping::query()->where('role', LedgerAccountRole::BranchCash)->sole()->only(['mappable_type', 'mappable_id', 'business_account_id', 'business_account_code']))
        ->toBe(['mappable_type' => 'branch', 'mappable_id' => $this->branch->id, 'business_account_id' => 101, 'business_account_code' => '1010'])
        ->and(AccountingAccountMapping::query()->where('role', LedgerAccountRole::Expense)->sole()->mappable_id)->toBe($costCode->id);
});
test('an account Business no longer offers is refused and nothing is saved', function () {
    fakeBusinessAccountsForSettingsTest([501 => ['1450', 'Staff advances']]);

    $this->actingAs($this->user)
        ->put(route('accounting-integration.update'), settingsFormForSettingsTest([
            'accounts' => ['staff_advances' => '501', 'cash_clearing' => '999'],
        ]))
        ->assertSessionHasErrors(['accounts.cash_clearing' => __('accounting.settings.account_unavailable')]);

    expect(AccountingAccountMapping::query()->count())->toBe(0)
        ->and(app(SettingsService::class)->getAccountingIntegrationSettings()['enabled'])->toBeFalse();
});
test('accounts already checked are kept without asking Business again', function () {
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => true, 'live_from' => null]);
    AccountingAccountMapping::factory()->create(['role' => LedgerAccountRole::StaffAdvances, 'business_account_id' => 501]);

    $this->actingAs($this->user)
        ->put(route('accounting-integration.update'), settingsFormForSettingsTest(['enabled' => '0', 'accounts' => ['staff_advances' => '501']]))
        ->assertSessionHasNoErrors();

    Http::assertNothingSent();
    expect(AccountingAccountMapping::query()->sole()->business_account_id)->toBe(501)
        ->and(app(SettingsService::class)->getAccountingIntegrationSettings()['enabled'])->toBeFalse();
});
test('switching the integration on with no go-live day starts it today', function () {
    $this->actingAs($this->user)
        ->put(route('accounting-integration.update'), settingsFormForSettingsTest(['live_from' => '']))
        ->assertSessionHasNoErrors();

    expect(app(SettingsService::class)->getAccountingIntegrationSettings()['live_from'])->toBe(today()->toDateString());
});
test('saving with the integration off leaves an empty go-live day empty', function () {
    $this->actingAs($this->user)
        ->put(route('accounting-integration.update'), settingsFormForSettingsTest(['enabled' => '0', 'live_from' => '']))
        ->assertSessionHasNoErrors();

    expect(app(SettingsService::class)->getAccountingIntegrationSettings()['live_from'])->toBeNull();
});
test('clearing an account removes it', function () {
    AccountingAccountMapping::factory()->create(['role' => LedgerAccountRole::CashClearing]);

    $this->actingAs($this->user)
        ->put(route('accounting-integration.update'), settingsFormForSettingsTest(['accounts' => ['cash_clearing' => '']]))
        ->assertSessionHasNoErrors();

    expect(AccountingAccountMapping::query()->count())->toBe(0);
});
test('saving drops a Business address saved per tenant before the address was fixed', function () {
    app(App\Repositories\SettingsRepository::class)->set(App\Enums\Tenant\SettingKey::AccountingIntegration, ['enabled' => false, 'base_url' => 'https://acme-old.business.example.com', 'live_from' => null]);

    $this->actingAs($this->user)
        ->put(route('accounting-integration.update'), settingsFormForSettingsTest(['base_url' => 'https://evil.example.com']))
        ->assertSessionHasNoErrors();

    expect(app(App\Repositories\SettingsRepository::class)->get(App\Enums\Tenant\SettingKey::AccountingIntegration))->not->toHaveKey('base_url');
    Http::assertNothingSent();
});
test('picking accounts without a configured Business address is refused and nothing is sent', function () {
    config(['accounting-integration.business_url' => '']);

    $this->actingAs($this->user)
        ->put(route('accounting-integration.update'), settingsFormForSettingsTest(['accounts' => ['staff_advances' => '501']]))
        ->assertSessionHasErrors('business');

    expect(AccountingAccountMapping::query()->count())->toBe(0);
    Http::assertNothingSent();
});
test('saving sends the journals that were waiting for an account', function () {
    $waiting = LedgerPosting::factory()->create(['status' => LedgerPostingStatus::AwaitingMapping, 'next_attempt_at' => now()->addMinutes(5)]);
    $notWaiting = LedgerPosting::factory()->create(['next_attempt_at' => now()->addMinutes(5)]);

    $this->actingAs($this->user)
        ->put(route('accounting-integration.update'), settingsFormForSettingsTest())
        ->assertSessionHasNoErrors();

    expect($waiting->refresh()->next_attempt_at?->isFuture())->toBeFalse()
        ->and($notWaiting->refresh()->next_attempt_at?->isFuture())->toBeTrue();
});
test('account search asks Business for accounts matching the text', function () {
    fakeBusinessAccountsForSettingsTest([101 => ['1010', 'Petty cash Accra']]);

    $this->actingAs($this->user)
        ->getJson(route('accounting-integration.accounts', ['search' => 'petty']))
        ->assertOk()
        ->assertExactJson(['data' => [['id' => 101, 'code' => '1010', 'name' => 'Petty cash Accra']]]);

    Http::assertSent(function (Request $request): bool {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return str_starts_with($request->url(), ACCOUNTING_SETTINGS_ACCOUNTS_URL) && ($query['search'] ?? null) === 'petty';
    });
});
test('account search says so when Business cannot be asked', function () {
    Http::fake([
        'https://iam.example.com/oauth/token' => Http::response(['access_token' => 'journals-token', 'token_type' => 'Bearer', 'expires_in' => 3600]),
        ACCOUNTING_SETTINGS_ACCOUNTS_URL . '*' => Http::response([], 500),
    ]);

    $this->actingAs($this->user)
        ->getJson(route('accounting-integration.accounts', ['search' => 'petty']))
        ->assertStatus(503)
        ->assertJson(['message' => __('accounting.settings.lookup_failed')]);
});
test('account search asks the configured Business address, whatever the request names', function () {
    fakeBusinessAccountsForSettingsTest([101 => ['1010', 'Petty cash Accra']]);

    $this->actingAs($this->user)
        ->getJson(route('accounting-integration.accounts', ['base_url' => 'https://evil.example.com', 'search' => 'petty']))
        ->assertOk();

    Http::assertSent(fn(Request $request): bool => str_starts_with($request->url(), ACCOUNTING_SETTINGS_ACCOUNTS_URL));
    Http::assertNotSent(fn(Request $request): bool => str_contains($request->url(), 'evil.example.com'));
});
test('account search sends nothing when no Business address is configured', function () {
    config(['accounting-integration.business_url' => '']);

    $this->actingAs($this->user)->getJson(route('accounting-integration.accounts', ['search' => 'petty']))->assertStatus(503);

    Http::assertNothingSent();
});
test('the client refuses to send the token anywhere but the configured Business address', function (string $url) {
    Http::fake();

    expect(fn() => app(App\Services\AccountingBusinessClient::class)->request(['base_url' => $url, 'resource' => 'biz-soft|x', 'client_id' => 'flow-ledger-journals'], 'GET', '/api/v1/external-journals/accounts'))
        ->toThrow(RuntimeException::class);
    Http::assertNothingSent();
})->with(['another host' => ['https://evil.example.com'], 'a lookalike' => ['https://acme.business.example.com.evil.example.com'],
    'plain http' => ['http://acme.business.example.com'], 'an old tenant address' => ['https://acme-old.business.example.com']]);
test('testing the connection reports whether Business answered', function () {
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => false, 'live_from' => null]);
    fakeBusinessAccountsForSettingsTest([501 => ['1450', 'Staff advances']]);

    $this->actingAs($this->user)
        ->post(route('accounting-integration.test'))
        ->assertRedirect(route('accounting-integration.edit'))
        ->assertSessionHas('success', __('accounting.settings.test_passed'));
});
test('testing the connection reports why Business could not be reached', function () {
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => false, 'live_from' => null]);
    Http::fake([
        'https://iam.example.com/oauth/token' => Http::response(['error' => 'invalid_client'], 401),
    ]);

    $this->actingAs($this->user)
        ->post(route('accounting-integration.test'))
        ->assertSessionHas('error', __('accounting.settings.test_failed', ['reason' => 'IAM did not issue a bearer token for the Business organisation.']));
});
