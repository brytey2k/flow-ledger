<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);

use App\Enums\Tenant\PaymentRequestStatus;
use App\Enums\Tenant\SettingKey;
use App\Features\Ussd;
use App\Features\UssdOwnCodes;
use App\Models\Landlord\PhoneAccount;
use App\Models\Landlord\UssdChannel;
use App\Models\Tenant\Branch;
use App\Models\Tenant\CostCode;
use App\Models\Tenant\Currency;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\RetirementRequest;
use App\Models\Tenant\Setting;
use App\Models\Tenant\Staff;
use App\Models\Tenant\WorkflowInstance;
use App\Models\Tenant\WorkflowStage;
use App\Models\Tenant\WorkflowTemplate;
use App\Notifications\StageReadyForApprovalNotification;
use App\Services\SettingsService;
use App\Services\Ussd\UssdSession;
use App\Services\WorkflowEngineService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Pennant\Feature;
use Spatie\Activitylog\Models\Activity;

const MENU_PHONE = '+233244123456';

const MAIN_MENU = "1. Request advance\n2. My requests\n3. My retirements";

beforeEach(function () {
    Notification::fake();
    Cache::flush();
    Feature::for($this->tenant)->activate(Ussd::class);
    Feature::for($this->tenant)->activate(UssdOwnCodes::class);

    $this->currency = Currency::factory()->create(['short_name' => 'GHS']);
    $this->branch->update(['currency_id' => $this->currency->id]);
    $this->staff = Staff::factory()->create(['user_id' => $this->user->id, 'branch_id' => $this->branch->id, 'phone' => MENU_PHONE]);
    PhoneAccount::factory()->create(['tenant_id' => $this->tenant->id, 'user_id' => $this->user->id, 'phone' => MENU_PHONE]);
    $this->channel = UssdChannel::factory()->create(['tenant_id' => $this->tenant->id, 'token_hash' => UssdChannel::hashToken('menu'), 'provider_user_id' => 'USSD_TEST']);

    WorkflowTemplate::query()->delete();
    $this->template = WorkflowTemplate::factory()->advance()->create();
    $this->stage = WorkflowStage::factory()->for($this->template, 'template')->create(['name' => 'Branch Manager', 'display_order' => 1]);
    $this->stage->roles()->attach($this->role->id);
});

/** Eazi billing manages the tenant and has it suspended. */
function holdInBilling(App\Models\Tenant $tenant): void
{
    config(['billing.enabled' => true]);
    Feature::for($tenant)->activate(App\Features\BillingManaged::class);
    App\Models\Landlord\TenantEntitlement::factory()->suspended()->create(['tenant_id' => $tenant->id]);
}

/** One call of a session: an empty text starts it. */
function callMenu(string $text, string $sessionId = 'menu-1'): Illuminate\Testing\TestResponse
{
    return test()->postJson('/api/ussd/arkesel/menu', [
        'sessionID' => $sessionId,
        'userID' => 'USSD_TEST',
        'newSession' => $text === '',
        'msisdn' => '233244123456',
        'userData' => $text === '' ? '*928*1#' : $text,
        'network' => 'MTN',
    ])->assertOk();
}

/** Dials in, enters the PIN and then each answer; returns the last screen. */
function answerMenu(string ...$answers): string
{
    static $sessions = 0;
    RateLimiter::clear('ussd-phone:' . test()->channel->id . ':' . hash('sha256', MENU_PHONE));
    $sessionId = 'answers-' . ++$sessions;
    callMenu('', $sessionId);
    $message = '';

    foreach (['2580', ...$answers] as $answer) {
        $message = (string) callMenu($answer, $sessionId)->json('message');
        expect(mb_strlen($message))->toBeLessThanOrEqual(160);
    }

    return $message;
}

/** @param array<string, mixed> $attributes */
function myRequest(array $attributes = []): PaymentRequest
{
    return PaymentRequest::factory()->advance()->create([
        'staff_id' => test()->staff->id,
        'branch_id' => test()->branch->id,
        'currency_id' => test()->currency->id,
        'total_amount' => 500,
        ...$attributes,
    ]);
}

test('an advance is created, submitted and routed like a web request', function () {
    $costCode = CostCode::factory()->create();
    app(SettingsService::class)->setDefaultAdvanceCostCode($costCode->id);

    callMenu('');
    callMenu('2580')->assertJson(['message' => MAIN_MENU, 'continueSession' => true]);
    callMenu('1')->assertJson(['message' => "Amount in GHS\n0. Back"]);
    callMenu('200')->assertJson(['message' => "What is it for?\n0. Back"]);
    callMenu('Fuel to Tamale')->assertJson(['message' => "Request GHS 200.00 for Fuel to Tamale?\n1. Submit\n2. Cancel", 'continueSession' => true]);
    $last = callMenu('1');

    $request = PaymentRequest::query()->where('staff_id', $this->staff->id)->sole();
    $last->assertJson(['message' => "Request #{$request->id} submitted.\nWaiting for: Branch Manager", 'continueSession' => false]);

    expect($request->only('type', 'status', 'branch_id', 'currency_id', 'total_amount'))->toBe([
        'type' => 'advance',
        'status' => 'in_workflow',
        'branch_id' => $this->branch->id,
        'currency_id' => $this->currency->id,
        'total_amount' => '200.00',
    ])
        ->and($request->wasRequestedByUssd())->toBeTrue()
        ->and($request->submitted_at)->not->toBeNull()
        ->and($request->items()->sole()->only('description', 'amount', 'cost_code_id'))->toBe(['description' => 'Fuel to Tamale', 'amount' => '200.00', 'cost_code_id' => $costCode->id])
        ->and($request->activeWorkflowInstance->only('workflow_template_id', 'submitter_user_id', 'department_id'))->toBe([
            'workflow_template_id' => $this->template->id,
            'submitter_user_id' => $this->user->id,
            'department_id' => $this->staff->department_id,
        ])
        ->and(Activity::query()->forSubject($request)->where('causer_id', $this->user->id)->pluck('event')->all())->toContain('request.created', 'request.submitted');
});

test('the approvers of an advance are told about it', function () {
    $approver = App\Models\Tenant\User::factory()->create(['branch_id' => $this->branch->id, 'operational_branch_id' => $this->branch->id]);
    $approver->assignRole($this->role);

    answerMenu('1', '200', 'Fuel', '1');

    Notification::assertSentTo($approver, StageReadyForApprovalNotification::class);
});

test('a resent confirmation creates one request', function () {
    foreach (['', '2580', '1', '200', 'Fuel'] as $text) {
        callMenu($text);
    }
    $beforeConfirming = UssdSession::find(UssdSession::keyFor($this->channel, 'menu-1'));
    $first = callMenu('1')->json('message');

    expect(callMenu('1')->json('message'))->toBe($first);

    // As if the reply was lost before the session was saved: only the database can refuse the second one.
    $beforeConfirming->save();
    expect(callMenu('1')->json('message'))->toBe($first)
        ->and(PaymentRequest::query()->where('staff_id', $this->staff->id)->count())->toBe(1)
        ->and(WorkflowInstance::query()->where('submitter_user_id', $this->user->id)->count())->toBe(1);
});

test('an advance that cannot be requested is refused in plain words, before asking for an amount', function (Closure $change, string $problem) {
    $change($this);

    expect(answerMenu('1'))->toBe(__("ussd.dial.advance_problems.{$problem}"))
        ->and(PaymentRequest::query()->where('staff_id', $this->staff->id)->exists())->toBeFalse();
})->with([
    'no permission' => [fn($test) => $test->role->revokePermissionTo('create payment request'), 'no_permission'],
    'a branch outside their reach' => [fn($test) => $test->staff->update(['branch_id' => Branch::factory()->create(['currency_id' => $test->currency->id])->id]), 'no_branch'],
    'no currency' => [fn($test) => $test->branch->update(['currency_id' => null]), 'no_currency'],
    'no workflow' => [fn($test) => $test->template->delete(), 'no_workflow'],
    'a workflow without stages' => [fn($test) => $test->stage->delete(), 'no_workflow'],
    'an organisation on hold in billing' => [fn($test) => holdInBilling($test->tenant), 'on_hold'],
]);

test('a check that fails between the first screen and submitting leaves no draft', function () {
    foreach (['', '2580', '1', '200', 'Fuel'] as $text) {
        callMenu($text);
    }
    $this->role->revokePermissionTo('create payment request');

    callMenu('1')->assertJson(['message' => __('ussd.dial.advance_problems.no_permission'), 'continueSession' => false]);
    expect(PaymentRequest::query()->where('staff_id', $this->staff->id)->exists())->toBeFalse();
});

test('a submission that fails leaves no draft', function () {
    Exceptions::fake();
    $this->mock(WorkflowEngineService::class)->shouldReceive('startWorkflow')->andThrow(new RuntimeException('No'));

    expect(answerMenu('1', '200', 'Fuel', '1'))->toBe(__('ussd.dial.error'))
        ->and(PaymentRequest::query()->where('staff_id', $this->staff->id)->exists())->toBeFalse();
    Exceptions::assertReported(RuntimeException::class);
});

test('only amounts the web accepts are taken', function (string $amount, bool $isAccepted) {
    expect(answerMenu('1', $amount))->toBe($isAccepted ? "What is it for?\n0. Back" : "Enter an amount like 200 or 200.50.\nAmount in GHS\n0. Back");
})->with([
    ['0.01', true], ['200.5', true], ['9999999999999.99', true],
    ['0.00', false], ['200.555', false], ['10000000000000', false], ['-5', false], ['1,000', false], ['1e3', false], ['abc', false],
]);

test('an advance cannot be for more than the maximum amount', function () {
    app(SettingsService::class)->setUssdMaximumAmount('500.00');
    $asked = "Amount in GHS\nUp to GHS 500.00\n0. Back";

    expect(answerMenu('1'))->toBe($asked)
        ->and(answerMenu('1', '500'))->toBe("What is it for?\n0. Back")
        ->and(answerMenu('1', '500.01'))->toBe("That is more than you can request by USSD.\n{$asked}");

    foreach (['', '2580', '1', '500', 'Fuel'] as $text) {
        callMenu($text);
    }
    // Lowered by hand: saving it clears the tenant's cache, where only the tests keep their USSD sessions.
    Setting::query()->where('key', SettingKey::UssdMaximumAmount->value)->sole()->update(['value' => ['amount' => '499.99']]);
    Cache::tags(['settings'])->forget('setting:' . SettingKey::UssdMaximumAmount->value);
    expect(callMenu('1')->json('message'))->toStartWith('That is more than you can request by USSD.')
        ->and(PaymentRequest::query()->where('staff_id', $this->staff->id)->exists())->toBeFalse();
});

test('a purpose is tidied, kept whole and shortened on screen', function () {
    $purpose = str_repeat('b', 255);
    expect(answerMenu('1', '9999999999999.99', $purpose))->toContain(str_repeat('b', 50) . '...')->not->toContain(str_repeat('b', 51));

    answerMenu('1', '9999999999999.99', $purpose, '1');
    answerMenu('1', '5', 'Fuel   to  Tamale', '1');
    $requests = PaymentRequest::query()->where('staff_id', $this->staff->id)->orderBy('id')->get();
    expect($requests->map(fn(PaymentRequest $request): string => $request->items()->sole()->description)->all())->toBe([$purpose, 'Fuel to Tamale'])
        ->and($requests[0]->total_amount)->toBe('9999999999999.99');
});

test('going back or cancelling creates nothing', function () {
    expect(answerMenu('1', '0'))->toBe(MAIN_MENU)
        ->and(answerMenu('1', '200', '0'))->toBe("Amount in GHS\n0. Back")
        ->and(answerMenu('1', '200', 'Fuel', '0'))->toBe("What is it for?\n0. Back")
        ->and(answerMenu('1', '200', 'Fuel', '2'))->toBe(MAIN_MENU)
        ->and(answerMenu('1', '200', 'Fuel', '9'))->toContain('1. Submit')
        ->and(answerMenu('9'))->toBe(MAIN_MENU)
        ->and(PaymentRequest::query()->where('staff_id', $this->staff->id)->exists())->toBeFalse();
});

test('my requests lists the last five, newest first, and only the person\'s own', function () {
    $mine = collect(range(1, 6))->map(fn(int $day): PaymentRequest => myRequest(['total_amount' => $day * 100, 'created_at' => now()->subDays(10 - $day)]));
    PaymentRequest::factory()->create(['branch_id' => $this->branch->id]);

    $expected = $mine->reverse()->take(5)->values()->map(fn(PaymentRequest $request, int $i): string => ($i + 1) . ". #{$request->id} GHS {$request->total_amount}");
    expect(answerMenu('2'))->toBe("My requests\n{$expected->implode("\n")}\n0. Back")
        ->and(answerMenu('2', '2'))->toStartWith("Advance #{$mine[4]->id}\nGHS 500.00\n")
        // A position that isn't in the list, or a request's own number, opens nothing.
        ->and(answerMenu('2', '6'))->toStartWith('My requests')
        ->and(answerMenu('2', (string) $mine[0]->id))->toStartWith('My requests')
        ->and(answerMenu('2', '2', '0'))->toStartWith('My requests')
        ->and(answerMenu('2', '0'))->toBe(MAIN_MENU);
});

test('a request waiting for approval shows the stage it is waiting on', function () {
    answerMenu('1', '200', 'Fuel', '1');
    $id = PaymentRequest::query()->where('staff_id', $this->staff->id)->sole()->id;

    expect(answerMenu('2', '1'))->toBe("Advance #{$id}\nGHS 200.00\nWaiting for: Branch Manager\n0. Back");
});

test('every request and retirement status has its wording, in both languages', function (string $locale) {
    $this->user->update(['locale' => $locale]);
    $request = myRequest();

    foreach (PaymentRequestStatus::cases() as $status) {
        $request->update(['status' => $status->value]);
        expect(answerMenu('2', '1'))->toContain(__("ussd.dial.request_statuses.{$status->value}", locale: $locale))->not->toContain('ussd.dial');
    }

    $request->update(['status' => 'disbursed']);
    $retirement = RetirementRequest::factory()->create(['payment_request_id' => $request->id]);

    foreach (['draft', 'in_workflow', 'approved', 'settled', 'sent_back', 'cancelled'] as $status) {
        $retirement->update(['status' => $status]);
        expect(answerMenu('3', '2', '1'))->toContain(__("ussd.dial.retirement_statuses.{$status}", locale: $locale))->not->toContain('ussd.dial');
    }
})->with(['en', 'fr']);

test('advances to retire are the paid ones with no retirement, or only a cancelled one', function () {
    $paid = ['status' => 'disbursed', 'disbursed_at' => '2026-12-03 10:00:00'];
    $never = myRequest($paid);
    $cancelled = myRequest([...$paid, 'disbursed_at' => '2026-12-02 10:00:00']);
    RetirementRequest::factory()->create(['payment_request_id' => $cancelled->id, 'status' => 'cancelled']);
    RetirementRequest::factory()->create(['payment_request_id' => myRequest($paid)->id, 'status' => 'draft']);
    myRequest(['status' => 'approved']);
    PaymentRequest::factory()->expense()->create([...$paid, 'staff_id' => $this->staff->id]);
    PaymentRequest::factory()->advance()->create($paid);

    expect(answerMenu('3'))->toBe("1. Advances to retire (2)\n2. Submitted retirements\n0. Back")
        ->and(answerMenu('3', '1'))->toBe("Advances to retire\n1. #{$never->id} GHS 500.00\n2. #{$cancelled->id} GHS 500.00\n0. Back")
        ->and(answerMenu('3', '1', '1'))->toBe("Advance #{$never->id}\nGHS 500.00, paid 03 Dec\nSign in on the web to retire it.\n0. Back")
        ->and(answerMenu('3', '1', '1', '0'))->toStartWith('Advances to retire')
        ->and(answerMenu('3', '0'))->toBe(MAIN_MENU);
});

test('an approved retirement shows what is still to be paid', function (string $type, string $line) {
    $advance = myRequest(['status' => 'disbursed']);
    $retirement = RetirementRequest::factory()->approved()->create(['payment_request_id' => $advance->id, 'difference_type' => $type, 'difference_amount' => 20]);
    RetirementRequest::factory()->create();

    expect(answerMenu('3', '2'))->toBe("Submitted retirements\n1. #{$retirement->id} for advance #{$advance->id}\n0. Back")
        ->and(answerMenu('3', '2', '1'))->toBe("Retirement #{$retirement->id} for advance #{$advance->id}\nApproved, waiting to be settled\n{$line}0. Back")
        ->and(answerMenu('3', '2', '1', '0'))->toStartWith('Submitted retirements');
})->with([
    ['refund_to_company', "Refund GHS 20.00 to company\n"],
    ['pay_to_staff', "Company owes you GHS 20.00\n"],
    ['nil', ''],
]);

test('empty lists say so', function () {
    expect(answerMenu('2'))->toBe("You have no requests yet.\n0. Back")
        ->and(answerMenu('3', '1'))->toBe("You have no advances to retire.\n0. Back")
        ->and(answerMenu('3', '2'))->toBe("You have no retirements yet.\n0. Back");
});

test('the lists need the same permissions as the web', function () {
    $this->role->revokePermissionTo('access payment requests');
    expect(answerMenu('2'))->toBe(__('ussd.dial.not_allowed'))
        ->and(answerMenu('3', '1'))->toBe(__('ussd.dial.not_allowed'));

    $this->role->revokePermissionTo('access retirement requests');
    expect(answerMenu('3'))->toBe(__('ussd.dial.not_allowed'));
});

test('five very large amounts still fit on one screen', function () {
    foreach (range(1, 5) as $ignored) {
        myRequest(['total_amount' => '9999999999999.99']);
    }

    expect(answerMenu('2'))->toStartWith('My requests')->toContain('5. #');
});

test('access taken away during a session ends it', function (Closure $change, string $message) {
    callMenu('');
    callMenu('2580');
    $change($this);

    callMenu('2')->assertJson(['message' => __("ussd.dial.{$message}"), 'continueSession' => false]);
})->with([
    'the organisation turned USSD off' => [fn($test) => Feature::for($test->tenant)->deactivate(Ussd::class), 'not_registered'],
    'the phone number changed' => [fn($test) => $test->staff->update(['phone' => '+233200000001']), 'not_registered'],
    'the account was turned off' => [fn() => PhoneAccount::query()->delete(), 'not_registered'],
    'the account was locked' => [fn() => PhoneAccount::query()->update(['locked_at' => now()]), 'locked'],
]);

test('a new pin ends a session that began with the old one', function () {
    callMenu('');
    callMenu('2580');
    PhoneAccount::query()->update(['activated_at' => now()->addMinute()]);

    callMenu('1')->assertJson(['message' => __('ussd.dial.expired'), 'continueSession' => false]);
});

test('wrong pins before the right one are mentioned once', function (string $locale) {
    $this->user->update(['locale' => $locale]);
    PhoneAccount::query()->update(['failed_pin_attempts' => 4]);

    expect(answerMenu())->toStartWith(trans_choice('ussd.dial.wrong_pins_before', 4, locale: $locale) . "\n1. ")
        ->and(answerMenu())->toStartWith('1. ');
})->with(['en', 'fr']);

test('a failed query does not put phone numbers in the error message', function () {
    config(['database.connections.masked' => ['database' => config('database.connections.testing_pgsql.database')] + config('database.connections.pgsql')]);

    expect(fn() => DB::connection('masked')->select('select * from missing_table where phone = ?', [MENU_PHONE]))
        ->toThrow(fn(QueryException $e) => expect($e->getMessage())->not->toContain(MENU_PHONE));
});

test('approvers and the requester see that a request came by ussd', function (bool $byUssd) {
    $approver = App\Models\Tenant\User::factory()->create(['branch_id' => $this->branch->id, 'operational_branch_id' => $this->branch->id]);
    $approver->assignRole($this->role);

    if ($byUssd) {
        answerMenu('1', '200', 'Fuel', '1');
        $request = PaymentRequest::query()->where('staff_id', $this->staff->id)->sole();
    } else {
        $request = myRequest();
        app(App\Services\PaymentRequestService::class)->submit($request, $this->user);
    }

    $this->actingAs($approver)->get(route('approvals.show', $request->activeWorkflowInstance->activeInstanceStages()->sole()))
        ->assertInertia(fn(Assert $page) => $page->component('Tenant/Approvals/Show')->where('request.requestedByUssd', $byUssd)->etc());
    $this->actingAs($this->user)->get(route('payment-requests.show', $request))
        ->assertInertia(fn(Assert $page) => $page->component('Tenant/PaymentRequests/Show')->where('request.requestedByUssd', $byUssd)->etc());
})->with([true, false]);
