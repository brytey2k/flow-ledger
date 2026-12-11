<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\PayrollDeductionStatus;
use App\Enums\Tenant\PermissionKey;
use App\Features\EaziHrIntegration;
use App\Jobs\SendPayrollDeductionRequest;
use App\Models\Tenant\Currency;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\PayrollDeductionRequest;
use App\Models\Tenant\RetirementRequest;
use App\Models\Tenant\Staff;
use App\Services\PayrollDeductionService;
use App\Services\SettingsService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Pennant\Feature;

const DEDUCTION_TOKEN_URL = 'https://iam.example.com/oauth/token';
const DEDUCTION_EAZI_HR_URL = 'https://acme.eazi-hr.example.com';
const DEDUCTION_ENDPOINT = DEDUCTION_EAZI_HR_URL . '/api/v1/integrations/flow-ledger/deduction-requests';

beforeEach(function () {
    config(['cache.default' => 'array']);
    Cache::flush();
    config([
        'eazi-hr.product_slug' => 'eazi-hr',
        'eazi-hr.token_url' => DEDUCTION_TOKEN_URL,
        'eazi-hr.client_id' => 'flow-ledger-payroll',
        'eazi-hr.client_secret' => 'payroll-secret',
        'eazi-hr.allowed_hosts' => ['acme.eazi-hr.example.com'],
        'eazi-hr.block_private_addresses' => false,
        'eazi-hr.queue_connection' => 'redis',
    ]);
    Http::preventStrayRequests();

    $this->idpTenantId = (string) Str::uuid();
    $this->tenant->forceFill(['idp_tenant_id' => $this->idpTenantId])->save();
    Feature::for($this->tenant)->activate(EaziHrIntegration::class);
    app(SettingsService::class)->setEaziHrIntegrationSettings(['enabled' => true, 'client_id' => 'eazi-hr-client', 'base_url' => DEDUCTION_EAZI_HR_URL]);

    $this->employeeId = (string) Str::ulid();
    $this->staff = Staff::factory()->withBranch($this->branch)->create(['eazi_hr_id' => $this->employeeId, 'eazi_hr_version' => 1]);
    $this->currency = Currency::factory()->create(['short_name' => 'GHS']);
});
afterEach(function () {
    Feature::for($this->tenant)->forget(EaziHrIntegration::class);
});

/** @param array<string, mixed> $overrides */
function overdueAdvanceForDeductionTest(array $overrides = []): PaymentRequest
{
    return PaymentRequest::factory()->advance()->create([
        'staff_id' => test()->staff->id,
        'branch_id' => test()->branch->id,
        'currency_id' => test()->currency->id,
        'status' => 'disbursed',
        'total_amount' => '850.00',
        'disbursed_at' => now()->subDays(30),
        ...$overrides,
    ]);
}

/** @param array<string, mixed> $overrides */
function postDeductionForDeductionTest(PaymentRequest $advance, array $overrides = []): Illuminate\Testing\TestResponse
{
    return test()->actingAs(test()->user)->post(route('payment-requests.payroll-deduction.store', $advance), [
        'amount' => '850.00',
        'installments' => 2,
        'reason' => 'Unretired advance',
        ...$overrides,
    ]);
}

/** @param array<string, mixed> $overrides */
function deductionForDeductionTest(array $overrides = []): PayrollDeductionRequest
{
    $advance = overdueAdvanceForDeductionTest();

    return PayrollDeductionRequest::factory()->create([
        'staff_id' => test()->staff->id,
        'payment_request_id' => $advance->id,
        'amount' => '850.00',
        'currency' => 'GHS',
        'reference' => sprintf('PR-%05d', $advance->id),
        'requested_by_user_id' => test()->user->id,
        ...$overrides,
    ]);
}

function tokenResponseForDeductionTest(): array
{
    return [DEDUCTION_TOKEN_URL => Http::response(['access_token' => 'payroll-token', 'token_type' => 'Bearer', 'expires_in' => 3600])];
}

// ── Asking for a recovery ─────────────────────────────────────────────────

test('an overdue advance of a linked staff member offers recovery through payroll', function () {
    $advance = overdueAdvanceForDeductionTest();

    $this->actingAs($this->user)
        ->get(route('payment-requests.show', $advance))
        ->assertInertia(fn(Assert $page) => $page
            ->where('payrollDeductionOffer.amount', '850.00')
            ->where('payrollDeductionOffer.retirementDueOn', now()->subDays(30)->startOfDay()->addDays(7)->toDateString())
            ->where('payrollDeduction', null));
});
test('recovering through payroll records the request and queues it to be sent', function () {
    Queue::fake();
    $advance = overdueAdvanceForDeductionTest();

    postDeductionForDeductionTest($advance)
        ->assertRedirect(route('payment-requests.show', $advance))
        ->assertSessionHas('success');

    $deduction = PayrollDeductionRequest::query()->sole();
    expect($deduction->status)->toBe(PayrollDeductionStatus::Queued)
        ->and($deduction->amount)->toBe('850.00')
        ->and($deduction->currency)->toBe('GHS')
        ->and($deduction->installments)->toBe(2)
        ->and($deduction->reference)->toBe(sprintf('PR-%05d', $advance->id))
        ->and($deduction->requested_by_user_id)->toBe($this->user->id)
        ->and(Str::isUlid($deduction->external_id))->toBeTrue()
        ->and($advance->activities()->where('event', 'payroll_deduction.requested')->exists())->toBeTrue();
    Queue::assertPushed(SendPayrollDeductionRequest::class, fn(SendPayrollDeductionRequest $job): bool => $job->deductionId === $deduction->id && $job->tenantId === $this->tenant->id);
});
test('the page shows the request once made, and offers no second one', function () {
    $deduction = deductionForDeductionTest(['status' => PayrollDeductionStatus::Pending]);

    $this->actingAs($this->user)
        ->get(route('payment-requests.show', $deduction->payment_request_id))
        ->assertInertia(fn(Assert $page) => $page
            ->where('payrollDeduction.status', 'pending')
            ->where('payrollDeduction.reference', $deduction->reference)
            ->where('payrollDeductionOffer', null));
});
test('an advance cannot be sent to payroll when it is not allowed', function (Closure $arrange, string $message) {
    Queue::fake();
    $advance = overdueAdvanceForDeductionTest();
    $arrange($advance);

    postDeductionForDeductionTest($advance)->assertSessionHasErrors(['payroll_deduction' => __($message)]);

    expect(PayrollDeductionRequest::query()->where('payment_request_id', $advance->id)->where('status', PayrollDeductionStatus::Queued)->exists())->toBeFalse();
    Queue::assertNothingPushed();
})->with([
    'not yet due' => [fn(PaymentRequest $advance) => $advance->update(['disbursed_at' => now()->subDays(2)]), 'eazi_hr.deductions.refusals.not_overdue'],
    'already retired' => [fn(PaymentRequest $advance) => $advance->update(['status' => 'retired']), 'eazi_hr.deductions.refusals.not_overdue'],
    'a retirement under way' => [fn(PaymentRequest $advance) => RetirementRequest::factory()->create(['payment_request_id' => $advance->id, 'status' => 'in_workflow']), 'eazi_hr.deductions.refusals.not_overdue'],
    'staff not linked to eazi-hr' => [fn() => test()->staff->update(['eazi_hr_id' => null]), 'eazi_hr.deductions.refusals.not_linked'],
    'integration switched off' => [fn() => app(SettingsService::class)->setEaziHrIntegrationSettings(['enabled' => false, 'client_id' => 'eazi-hr-client', 'base_url' => DEDUCTION_EAZI_HR_URL]), 'eazi_hr.deductions.refusals.integration_off'],
    'a request already open' => [fn(PaymentRequest $advance) => PayrollDeductionRequest::factory()->create(['staff_id' => test()->staff->id, 'payment_request_id' => $advance->id, 'status' => PayrollDeductionStatus::Pending]), 'eazi_hr.deductions.refusals.already_open'],
    'already recovered' => [fn(PaymentRequest $advance) => PayrollDeductionRequest::factory()->create(['staff_id' => test()->staff->id, 'payment_request_id' => $advance->id, 'status' => PayrollDeductionStatus::Recovered, 'recovered_amount' => '850.00']), 'eazi_hr.deductions.refusals.already_recovered'],
    'all of it recovered before a rejection' => [fn(PaymentRequest $advance) => PayrollDeductionRequest::factory()->create(['staff_id' => test()->staff->id, 'payment_request_id' => $advance->id, 'status' => PayrollDeductionStatus::Rejected, 'recovered_amount' => '850.00']), 'eazi_hr.deductions.refusals.nothing_left'],
]);
test('an advance recovered through payroll cannot be recovered again', function () {
    Queue::fake();
    $recovered = deductionForDeductionTest(['status' => PayrollDeductionStatus::Recovered, 'recovered_amount' => '850.00']);
    $advance = PaymentRequest::query()->findOrFail($recovered->payment_request_id);

    postDeductionForDeductionTest($advance)->assertSessionHasErrors(['payroll_deduction' => __('eazi_hr.deductions.refusals.already_recovered')]);
    $this->actingAs($this->user)->get(route('payment-requests.show', $advance))
        ->assertInertia(fn($page) => $page->where('payrollDeductionOffer', null));

    expect(PayrollDeductionRequest::query()->where('payment_request_id', $advance->id)->count())->toBe(1);
    Queue::assertNothingPushed();
});
test('after a partial recovery is rejected, only what is left can be asked for', function () {
    Queue::fake();
    $rejected = deductionForDeductionTest(['status' => PayrollDeductionStatus::Rejected, 'recovered_amount' => '300.00']);
    $advance = PaymentRequest::query()->findOrFail($rejected->payment_request_id);

    $this->actingAs($this->user)->get(route('payment-requests.show', $advance))
        ->assertInertia(fn($page) => $page->where('payrollDeductionOffer.amount', '550.00'));

    postDeductionForDeductionTest($advance, ['amount' => '551.00'])
        ->assertSessionHasErrors(['amount' => __('eazi_hr.deductions.amount_too_large', ['amount' => '550.00'])]);
    expect(PayrollDeductionRequest::query()->where('payment_request_id', $advance->id)->count())->toBe(1);

    postDeductionForDeductionTest($advance, ['amount' => '550.00'])->assertSessionHasNoErrors();
    expect(PayrollDeductionRequest::query()->where('payment_request_id', $advance->id)->where('status', PayrollDeductionStatus::Queued)->value('amount'))->toBe('550.00');
});
test('a new request may follow one that was rejected', function () {
    Queue::fake();
    $rejected = deductionForDeductionTest(['status' => PayrollDeductionStatus::Rejected]);
    $advance = PaymentRequest::query()->findOrFail($rejected->payment_request_id);

    postDeductionForDeductionTest($advance)->assertSessionHasNoErrors();

    expect(PayrollDeductionRequest::query()->where('payment_request_id', $advance->id)->count())->toBe(2);
});
test('no more than the advance can be recovered', function () {
    Queue::fake();
    $advance = overdueAdvanceForDeductionTest();

    postDeductionForDeductionTest($advance, ['amount' => '850.01'])->assertSessionHasErrors('amount');

    expect(PayrollDeductionRequest::query()->exists())->toBeFalse();
});
test('recovering through payroll needs the request payroll deduction permission', function () {
    $this->role->revokePermissionTo(PermissionKey::RequestPayrollDeduction->value);
    $advance = overdueAdvanceForDeductionTest();

    postDeductionForDeductionTest($advance)->assertForbidden();

    $this->actingAs($this->user)
        ->get(route('payment-requests.show', $advance))
        ->assertInertia(fn(Assert $page) => $page->where('payrollDeductionOffer', null));
});

// ── Sending ───────────────────────────────────────────────────────────────

test('the job sends the request to eazi-hr with a token for the tenant\'s eazi-hr organisation', function () {
    $deduction = deductionForDeductionTest();
    Http::fake([
        ...tokenResponseForDeductionTest(),
        DEDUCTION_ENDPOINT => Http::response(['data' => ['external_id' => $deduction->external_id, 'status' => 'pending']], 202),
    ]);

    app(PayrollDeductionService::class)->send($deduction->id);

    $deduction->refresh();
    expect($deduction->status)->toBe(PayrollDeductionStatus::Pending)
        ->and($deduction->sent_at)->not->toBeNull()
        ->and($deduction->attempts)->toBe(1);
    Http::assertSent(fn(Request $request): bool => $request->url() === DEDUCTION_TOKEN_URL
        && $request['resource'] === 'eazi-hr|' . $this->idpTenantId
        && $request['client_id'] === 'flow-ledger-payroll');
    Http::assertSent(fn(Request $request): bool => $request->url() === DEDUCTION_ENDPOINT
        && $request->method() === 'POST'
        && $request->hasHeader('Authorization', 'Bearer payroll-token')
        && $request['external_id'] === $deduction->external_id
        && $request['employee_external_id'] === $this->employeeId
        && $request['amount'] === '850.00'
        && $request['currency'] === 'GHS'
        && $request['installments'] === 1
        && $request['reference'] === $deduction->reference
        && $request['requested_by'] === ['name' => $this->user->name, 'email' => $this->user->email]);
});
test('a request eazi-hr rejects at once is recorded as rejected with its reason', function () {
    $deduction = deductionForDeductionTest();
    Http::fake([
        ...tokenResponseForDeductionTest(),
        DEDUCTION_ENDPOINT => Http::response(['data' => [
            'external_id' => $deduction->external_id,
            'status' => 'rejected',
            'recovered_amount' => '0.00',
            'rejection_reason' => 'This employee is not on payroll in eazi-hr.',
        ]], 202),
    ]);

    app(PayrollDeductionService::class)->send($deduction->id);

    $deduction->refresh();
    expect($deduction->status)->toBe(PayrollDeductionStatus::Rejected)
        ->and($deduction->rejection_reason)->toBe('This employee is not on payroll in eazi-hr.')
        ->and($deduction->sent_at)->not->toBeNull()
        ->and($deduction->last_error)->toBeNull();
});
test('a rejected token is replaced once and the request repeated', function () {
    $deduction = deductionForDeductionTest();
    Http::fake([
        ...tokenResponseForDeductionTest(),
        DEDUCTION_ENDPOINT => Http::sequence()
            ->push(['message' => 'Unauthenticated.'], 401)
            ->push(['data' => ['external_id' => $deduction->external_id, 'status' => 'pending']], 202),
    ]);

    app(PayrollDeductionService::class)->send($deduction->id);

    expect($deduction->refresh()->status)->toBe(PayrollDeductionStatus::Pending);
    Http::assertSentCount(4);
});
test('a request eazi-hr refuses to take is marked failed and not tried again', function () {
    $deduction = deductionForDeductionTest();
    Http::fake([
        ...tokenResponseForDeductionTest(),
        DEDUCTION_ENDPOINT => Http::response(['message' => 'The employee_external_id is unknown.'], 422),
    ]);

    app(PayrollDeductionService::class)->send($deduction->id);

    $deduction->refresh();
    expect($deduction->status)->toBe(PayrollDeductionStatus::Failed)
        ->and($deduction->last_error)->toContain('unknown');
});
test('a request eazi-hr cannot take now stays queued and throws, for the job to try again later', function () {
    $deduction = deductionForDeductionTest();
    Http::fake([
        ...tokenResponseForDeductionTest(),
        DEDUCTION_ENDPOINT => Http::response(['message' => 'Down for maintenance'], 503),
    ]);

    expect(fn() => app(PayrollDeductionService::class)->send($deduction->id))->toThrow(RuntimeException::class);

    $deduction->refresh();
    expect($deduction->status)->toBe(PayrollDeductionStatus::Queued)
        ->and($deduction->last_error)->toContain('503');
});
test('the job retries with a growing wait', function () {
    config(['eazi-hr.retry_backoff' => [30, 120, 600]]);
    $job = new SendPayrollDeductionRequest($this->tenant->id, 1);

    expect($job->backoff())->toBe([30, 120, 600])
        ->and($job->tries())->toBe(4)
        ->and($job->uniqueId())->toBe($this->tenant->id . ':1');
});

// ── Reading the status back ───────────────────────────────────────────────

test('the scheduled sync reads each open request\'s status back from eazi-hr', function () {
    $recovering = deductionForDeductionTest(['status' => PayrollDeductionStatus::Accepted, 'sent_at' => now()]);
    $rejected = deductionForDeductionTest(['status' => PayrollDeductionStatus::Pending, 'sent_at' => now()]);
    $settled = deductionForDeductionTest(['status' => PayrollDeductionStatus::Recovered, 'sent_at' => now()]);
    Http::fake([
        ...tokenResponseForDeductionTest(),
        DEDUCTION_ENDPOINT . '/' . $recovering->external_id => Http::response(['data' => ['external_id' => $recovering->external_id, 'status' => 'recovering', 'recovered_amount' => '425.00', 'rejection_reason' => null]]),
        DEDUCTION_ENDPOINT . '/' . $rejected->external_id => Http::response(['data' => ['external_id' => $rejected->external_id, 'status' => 'rejected', 'recovered_amount' => '0.00', 'rejection_reason' => 'Staff member has left']]),
    ]);

    $this->artisan('eazi-hr:sync-deductions', ['--tenants' => [$this->tenant->id]])->assertSuccessful();

    $recovering->refresh();
    $rejected->refresh();
    expect($recovering->status)->toBe(PayrollDeductionStatus::Recovering)
        ->and($recovering->recovered_amount)->toBe('425.00')
        ->and($rejected->status)->toBe(PayrollDeductionStatus::Rejected)
        ->and($rejected->rejection_reason)->toBe('Staff member has left')
        ->and($settled->refresh()->status)->toBe(PayrollDeductionStatus::Recovered);
    Http::assertNotSent(fn(Request $request): bool => str_contains($request->url(), $settled->external_id));
    expect(PaymentRequest::query()->findOrFail($rejected->payment_request_id)->activities()->where('event', 'payroll_deduction.status_changed')->exists())->toBeTrue();
});
test('a request eazi-hr no longer knows is queued to be sent again', function () {
    Queue::fake();
    $lost = deductionForDeductionTest(['status' => PayrollDeductionStatus::Pending, 'sent_at' => now()]);
    Http::fake([
        ...tokenResponseForDeductionTest(),
        DEDUCTION_ENDPOINT . '/' . $lost->external_id => Http::response(['message' => 'Not found.'], 404),
    ]);

    $this->artisan('eazi-hr:sync-deductions', ['--tenants' => [$this->tenant->id]])->assertSuccessful();

    expect($lost->refresh()->status)->toBe(PayrollDeductionStatus::Queued)
        ->and($lost->sent_at)->toBeNull();
    Queue::assertPushed(SendPayrollDeductionRequest::class, fn(SendPayrollDeductionRequest $job): bool => $job->deductionId === $lost->id);
});
test('the scheduled sync queues again a request whose sending gave up', function () {
    Queue::fake();
    Http::fake();
    $stale = deductionForDeductionTest(['status' => PayrollDeductionStatus::Queued]);
    PayrollDeductionRequest::query()->whereKey($stale->id)->update(['updated_at' => now()->subHour()]);
    $fresh = deductionForDeductionTest(['status' => PayrollDeductionStatus::Queued]);

    $this->artisan('eazi-hr:sync-deductions', ['--tenants' => [$this->tenant->id]])->assertSuccessful();

    Queue::assertPushed(SendPayrollDeductionRequest::class, 1);
    Queue::assertPushed(SendPayrollDeductionRequest::class, fn(SendPayrollDeductionRequest $job): bool => $job->deductionId === $stale->id);
    expect($fresh->refresh()->status)->toBe(PayrollDeductionStatus::Queued);
});
test('the scheduled sync leaves a tenant with the integration off alone', function () {
    Http::fake();
    app(SettingsService::class)->setEaziHrIntegrationSettings(['enabled' => false, 'client_id' => 'eazi-hr-client', 'base_url' => DEDUCTION_EAZI_HR_URL]);
    deductionForDeductionTest(['status' => PayrollDeductionStatus::Pending, 'sent_at' => now()]);

    $this->artisan('eazi-hr:sync-deductions', ['--tenants' => [$this->tenant->id]])->assertSuccessful();

    Http::assertNothingSent();
});
