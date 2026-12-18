<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);

use App\Features\BillingManaged;
use App\Features\MultiCurrency;
use App\Interfaces\FeatureFlagServiceInterface;
use App\Models\Landlord\TenantEntitlement;
use App\Models\Tenant\Staff;
use App\Services\PennantFeatureFlagService;
use App\Support\BillingSignature;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Pennant\Feature;

beforeEach(function () {
    config(['billing.enabled' => true, 'billing.secret' => 'shared-secret', 'billing.url' => 'https://billing.test']);
    $this->iamTenantId = 'iam-' . Str::random(10);
    $this->tenant->forceFill(['idp_tenant_id' => $this->iamTenantId, 'provisioned_at' => $this->tenant->getAttribute('provisioned_at') ?? now()])->saveQuietly();
});

/**
 * An answer from billing, signed as billing signs its answers unless told otherwise.
 *
 * @param array<string, mixed> $data
 * @param string $secret
 */
function billingAnswer(array $data, string $secret = 'shared-secret'): GuzzleHttp\Promise\PromiseInterface
{
    $body = (string) json_encode($data, JSON_UNESCAPED_SLASHES);
    $timestamp = now()->getTimestamp();

    return Http::response($body, 200, [
        'Content-Type' => 'application/json',
        BillingSignature::TIMESTAMP_HEADER => (string) $timestamp,
        BillingSignature::SIGNATURE_HEADER => BillingSignature::sign($body, $secret, $timestamp),
    ]);
}

/** @return array<string, mixed> */
function pulledEntitlements(string $iamTenantId, int $version, bool $multiCurrency): array
{
    return [
        'iam_tenant_id' => $iamTenantId,
        'product' => 'flow-ledger',
        'version' => $version,
        'status' => 'active',
        'plan' => 'flow-ledger-standard',
        'features' => ['multiCurrency' => $multiCurrency],
        'limits' => ['staff' => null],
        'read_only' => false,
        'trial_ends_at' => null,
        'current_period_end' => null,
        'data_deletion_due_on' => null,
    ];
}

/** Whether a call to billing was signed with the shared secret over its method, path and query, and body. */
function isSignedForBilling(Request $request): bool
{
    $uri = $request->toPsrRequest()->getUri();
    $pathAndQuery = $uri->getPath() . ($uri->getQuery() === '' ? '' : '?' . $uri->getQuery());

    return BillingSignature::verify(
        BillingSignature::requestContent($request->method(), $pathAndQuery, $request->body()),
        'shared-secret',
        $request->header(BillingSignature::TIMESTAMP_HEADER)[0] ?? null,
        $request->header(BillingSignature::SIGNATURE_HEADER)[0] ?? null,
    );
}

test('the pull reads every page, stores and applies each tenant\'s entitlements', function () {
    // The tenant tests stub the flag service; this one checks the flags really change.
    app()->bind(FeatureFlagServiceInterface::class, PennantFeatureFlagService::class);
    Feature::for($this->tenant)->activate(BillingManaged::class);
    Feature::for($this->tenant)->deactivate(MultiCurrency::class);
    Http::fake([
        'billing.test/api/v1/entitlements/flow-ledger?page=1' => billingAnswer(['data' => [pulledEntitlements('someone-else', 1, true)], 'next_page' => 2]),
        'billing.test/api/v1/entitlements/flow-ledger?page=2' => billingAnswer(['data' => [pulledEntitlements($this->iamTenantId, 7, true)], 'next_page' => null]),
    ]);

    $this->artisan('billing:pull-entitlements')
        ->expectsOutputToContain('Stored 1, already up to date 0, unknown tenant 1, invalid 0.')
        ->assertSuccessful();

    expect(TenantEntitlement::query()->where('tenant_id', $this->tenant->id)->sole()->version)->toBe(7)
        ->and(Feature::for($this->tenant)->active(MultiCurrency::class))->toBeTrue();
    Http::assertSentCount(2);
    Http::assertSent(fn(Request $request) => isSignedForBilling($request));
});

test('the pull keeps a newer version it already has', function () {
    TenantEntitlement::factory()->create(['tenant_id' => $this->tenant->id, 'version' => 9]);
    Http::fake(['billing.test/*' => billingAnswer(['data' => [pulledEntitlements($this->iamTenantId, 8, true)], 'next_page' => null])]);

    $this->artisan('billing:pull-entitlements')->expectsOutputToContain('already up to date 1')->assertSuccessful();

    expect(TenantEntitlement::query()->where('tenant_id', $this->tenant->id)->sole()->version)->toBe(9);
});

test('the pull refuses an answer billing did not sign', function () {
    Http::fake(['billing.test/*' => billingAnswer(['data' => [pulledEntitlements($this->iamTenantId, 3, true)], 'next_page' => null], 'not-the-secret')]);

    expect(fn() => $this->artisan('billing:pull-entitlements')->run())->toThrow(RuntimeException::class);
    expect(TenantEntitlement::query()->where('tenant_id', $this->tenant->id)->exists())->toBeFalse();
});

test('the count report sends each tenant\'s active staff, signed', function () {
    Staff::query()->delete();
    Staff::factory()->count(3)->create(['branch_id' => $this->branch->id]);
    Staff::factory()->create(['branch_id' => $this->branch->id])->delete();
    Http::fake(['billing.test/api/v1/usage/flow-ledger' => Http::response(['recorded' => 1, 'unknown' => []])]);

    $this->artisan('billing:report-counts', ['--tenants' => [$this->tenant->id]])
        ->expectsOutputToContain('Reported 1 tenant(s); billing recorded 1.')
        ->assertSuccessful();

    Http::assertSent(fn(Request $request) => $request->method() === 'POST'
        && $request->data() === ['counts' => [['iam_tenant_id' => $this->iamTenantId, 'quantity' => 3]]]
        && isSignedForBilling($request));
});

test('the count report names tenants billing does not know', function () {
    Http::fake(['billing.test/*' => Http::response(['recorded' => 0, 'unknown' => [$this->iamTenantId]])]);

    $this->artisan('billing:report-counts', ['--tenants' => [$this->tenant->id]])
        ->expectsOutputToContain('Billing has no subscription for: ' . $this->iamTenantId)
        ->assertSuccessful();
});

test('neither command calls billing while it is switched off', function (string $command) {
    config(['billing.enabled' => false]);
    Http::fake();

    $this->artisan($command)->expectsOutputToContain('Billing is switched off')->assertSuccessful();

    Http::assertNothingSent();
})->with(['billing:pull-entitlements', 'billing:report-counts']);
