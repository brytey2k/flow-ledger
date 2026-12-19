<?php

declare(strict_types=1);

uses(Tests\LandlordTestCase::class);

use App\Enums\FeatureFlag;
use App\Features\BillingManaged;
use App\Features\LocalAuth;
use App\Features\MultiCurrency;
use App\Features\Ussd;
use App\Features\UssdOwnCodes;
use App\Models\Landlord\TenantEntitlement;
use App\Support\BillingSignature;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Pennant\Feature;

beforeEach(function () {
    config(['billing.enabled' => true, 'billing.secret' => 'shared-secret', 'billing.url' => 'https://billing.test']);
    $this->tenant->forceFill(['idp_tenant_id' => 'iam-' . Str::random(10)])->saveQuietly();
});

/**
 * Billing's payload for the test tenant, as billing would push it.
 *
 * @param array<string, mixed> $overrides
 *
 * @return array<string, mixed>
 */
function entitlementsPayload(array $overrides = []): array
{
    return [
        'iam_tenant_id' => test()->tenant->getAttribute('idp_tenant_id'),
        'product' => 'flow-ledger',
        'version' => 1,
        'status' => 'active',
        'plan' => 'flow-ledger-standard',
        'features' => ['multiCurrency' => true, 'ussd' => true, 'ussdOwnCodes' => false, 'localAuth' => false, 'somethingElse' => true],
        'limits' => ['staff' => 50],
        'read_only' => false,
        'trial_ends_at' => null,
        'current_period_end' => '2027-02-15',
        'data_deletion_due_on' => null,
        ...$overrides,
    ];
}

/**
 * Posts a body to the push endpoint, signed as billing signs it unless told otherwise.
 *
 * @param array<string, mixed>|string $payload
 * @param string|null $secret
 * @param int|null|null $timestamp
 * @param string|null|null $signature
 */
function pushEntitlements(array|string $payload, string|null $secret = 'shared-secret', int|null $timestamp = null, string|null $signature = null): TestResponse
{
    $body = is_string($payload) ? $payload : (string) json_encode($payload);
    $timestamp ??= now()->getTimestamp();
    $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_BILLING_DELIVERY_ID' => '42'];

    if ($secret !== null) {
        $headers['HTTP_X_BILLING_TIMESTAMP'] = (string) $timestamp;
        $headers['HTTP_X_BILLING_SIGNATURE'] = $signature ?? BillingSignature::sign($body, $secret, $timestamp);
    }

    return test()->call('POST', '/webhooks/billing/entitlements', [], [], [], $headers, $body);
}

test('the endpoint answers 503 while billing is switched off', function () {
    config(['billing.enabled' => false]);

    pushEntitlements(entitlementsPayload())->assertStatus(503);

    expect(TenantEntitlement::query()->where('tenant_id', $this->tenant->id)->exists())->toBeFalse();
});

test('a push without a signature is refused', function () {
    pushEntitlements(entitlementsPayload(), secret: null)->assertUnauthorized();
});

test('a push signed with another secret is refused', function () {
    pushEntitlements(entitlementsPayload(), secret: 'not-the-secret')->assertUnauthorized();
});

test('a push whose body was changed after signing is refused', function () {
    $timestamp = now()->getTimestamp();
    $signature = BillingSignature::sign((string) json_encode(entitlementsPayload()), 'shared-secret', $timestamp);

    pushEntitlements(entitlementsPayload(['read_only' => true]), timestamp: $timestamp, signature: $signature)->assertUnauthorized();
});

test('a push signed more than five minutes ago is refused', function () {
    pushEntitlements(entitlementsPayload(), timestamp: now()->subSeconds(301)->getTimestamp())->assertUnauthorized();
});

test('a push signed more than five minutes ahead is refused', function () {
    pushEntitlements(entitlementsPayload(), timestamp: now()->addSeconds(301)->getTimestamp())->assertUnauthorized();
});

test('a push signed within five minutes is taken', function () {
    pushEntitlements(entitlementsPayload(), timestamp: now()->subSeconds(290)->getTimestamp())->assertOk();
});

test('a push for an unknown tenant gets 404', function () {
    pushEntitlements(entitlementsPayload(['iam_tenant_id' => 'nobody']))->assertNotFound();
});

test('a push for another product or with a bad status is refused as invalid', function (array $overrides) {
    pushEntitlements(entitlementsPayload($overrides))->assertUnprocessable();
})->with([
    'another product' => [['product' => 'eazi-hr']],
    'unknown status' => [['status' => 'frozen']],
    'no version' => [['version' => null]],
]);

test('a push is stored', function () {
    pushEntitlements(entitlementsPayload())->assertOk()->assertJson(['status' => 'stored']);

    $stored = TenantEntitlement::query()->where('tenant_id', $this->tenant->id)->sole();

    expect($stored->version)->toBe(1)
        ->and($stored->status->value)->toBe('active')
        ->and($stored->plan)->toBe('flow-ledger-standard')
        ->and($stored->features['multiCurrency'])->toBeTrue()
        ->and($stored->staffLimit())->toBe(50)
        ->and($stored->current_period_end?->toDateString())->toBe('2027-02-15');
});

test('a newer version replaces the stored one', function () {
    pushEntitlements(entitlementsPayload(['version' => 3]))->assertOk();
    pushEntitlements(entitlementsPayload(['version' => 4, 'status' => 'past_due']))->assertOk()->assertJson(['status' => 'stored']);

    $stored = TenantEntitlement::query()->where('tenant_id', $this->tenant->id)->sole();
    expect($stored->version)->toBe(4)->and($stored->status->value)->toBe('past_due');
});

test('an older or equal version is ignored with 200', function (int $version) {
    pushEntitlements(entitlementsPayload(['version' => 5]))->assertOk();
    pushEntitlements(entitlementsPayload(['version' => $version, 'status' => 'suspended', 'read_only' => true]))
        ->assertOk()
        ->assertJson(['status' => 'ignored']);

    $stored = TenantEntitlement::query()->where('tenant_id', $this->tenant->id)->sole();
    expect($stored->version)->toBe(5)->and($stored->read_only)->toBeFalse();
})->with([
    'older' => 4,
    'equal' => 5,
]);

test('while billing does not manage the tenant its own flags are kept', function () {
    Feature::for($this->tenant)->deactivate(MultiCurrency::class);

    pushEntitlements(entitlementsPayload())->assertOk();

    expect(Feature::for($this->tenant)->active(MultiCurrency::class))->toBeFalse();
});

test('while billing manages the tenant its features become the flags, except the sign-in ones', function () {
    Feature::for($this->tenant)->activate(BillingManaged::class);
    Feature::for($this->tenant)->deactivate(MultiCurrency::class);
    Feature::for($this->tenant)->deactivate(Ussd::class);
    Feature::for($this->tenant)->activate(UssdOwnCodes::class);
    Feature::for($this->tenant)->activate(LocalAuth::class);

    pushEntitlements(entitlementsPayload())->assertOk();

    expect(Feature::for($this->tenant)->active(MultiCurrency::class))->toBeTrue()
        ->and(Feature::for($this->tenant)->active(Ussd::class))->toBeTrue()
        ->and(Feature::for($this->tenant)->active(UssdOwnCodes::class))->toBeFalse()
        // Billing sent localAuth off, but sign-in flags are never billing's.
        ->and(Feature::for($this->tenant)->active(LocalAuth::class))->toBeTrue();
});

test('a flag billing did not send is left as it is', function () {
    Feature::for($this->tenant)->activate(BillingManaged::class);
    Feature::for($this->tenant)->activate(FeatureFlag::AccountingIntegration->featureClass());

    pushEntitlements(entitlementsPayload())->assertOk();

    expect(Feature::for($this->tenant)->active(FeatureFlag::AccountingIntegration->featureClass()))->toBeTrue();
});

test('an ignored older version is not applied', function () {
    Feature::for($this->tenant)->activate(BillingManaged::class);
    pushEntitlements(entitlementsPayload(['version' => 2]))->assertOk();

    pushEntitlements(entitlementsPayload(['version' => 1, 'features' => ['multiCurrency' => false]]))->assertOk();

    expect(Feature::for($this->tenant)->active(MultiCurrency::class))->toBeTrue();
});
