<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\LedgerAccountRole;
use App\Enums\Tenant\LedgerPostingStatus;
use App\Enums\Tenant\LedgerReconciliationStatus;
use App\Models\Tenant\AccountingAccountMapping;
use App\Models\Tenant\Branch;
use App\Models\Tenant\CashbookEntry;
use App\Models\Tenant\CashCount;
use App\Models\Tenant\CostCode;
use App\Models\Tenant\LedgerPosting;
use App\Models\Tenant\LedgerReconciliation;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\RetirementRequest;
use App\Models\Tenant\User;
use App\Models\Tenant\WorkflowAction;
use App\Services\AccountingIntegrationService;
use App\Services\DemoDataService;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

test('demo:seed refuses to run outside local, testing and staging without --force', function () {
    app()->detectEnvironment(fn(): string => 'production');

    $this->artisan('demo:seed')
        ->expectsOutputToContain('only runs in local, testing or staging')
        ->assertFailed();
});

test('the demo data service seeds people, workflows and requests in every state, and a rerun adds no duplicates', function () {
    // Same mail setup as demo:seed: queued notification mail runs inline into the in-memory mailer.
    config(['mail.default' => 'array', 'queue.default' => 'sync']);
    Storage::fake('local');

    $result = app(DemoDataService::class)->seed();

    expect($result['created'])->toBeTrue();

    $admin = User::where('email', DemoDataService::ADMIN_EMAIL)->firstOrFail();
    expect(Hash::check(DemoDataService::PASSWORD, $admin->password))->toBeTrue()
        ->and($admin->hasRole(config()->string('roles.system_admin_name')))->toBeTrue()
        ->and($admin->staffProfile)->not->toBeNull()
        ->and(User::where('email', 'efua.owusu@demo.test')->firstOrFail()->hasRole('Finance Director'))->toBeTrue()
        ->and(Branch::whereIn('code', ['HO', 'ACC', 'KSI', 'TML', 'TKD'])->count())->toBe(5);

    $statuses = PaymentRequest::pluck('status')->unique()->sort()->values()->all();
    expect($statuses)->toEqualCanonicalizing(['approved', 'cancelled', 'denied', 'disbursed', 'draft', 'in_workflow', 'retired', 'sent_back'])
        ->and(PaymentRequest::count())->toBe(25)
        ->and(PaymentRequest::whereNotNull('disbursement_reference')->count())->toBe(13)
        ->and(RetirementRequest::where('status', 'settled')->pluck('difference_type')->sort()->values()->all())
        ->toBe(['nil', 'pay_to_staff', 'refund_to_company'])
        ->and(WorkflowAction::where('action', 'send_back')->count())->toBe(3)
        ->and(CashbookEntry::where('sourceable_type', PaymentRequest::class)->count())->toBe(13)
        ->and(CashCount::count())->toBe(2)
        ->and(PaymentRequest::where('status', 'disbursed')->min('disbursed_at'))->toBeLessThan(now()->subDays(30)->toDateTimeString())
        ->and(Mail::mailer('array')->getSymfonyTransport()->messages())->not->toBeEmpty();

    expect(app(DemoDataService::class)->seed()['created'])->toBeFalse()
        ->and(PaymentRequest::count())->toBe(25);
});

test('the demo shows the accounting integration switched on, with journals in every state Business can answer', function (string $today) {
    // Early in a month the latest journals belong to last month, so the demo must not pick an empty month to reconcile.
    $this->travelTo(Illuminate\Support\Carbon::parse($today));
    config(['mail.default' => 'array', 'queue.default' => 'sync']);
    Storage::fake('local');
    Http::preventStrayRequests();

    app(DemoDataService::class)->seed();

    $statuses = LedgerPosting::query()->pluck('status')->countBy(fn(LedgerPostingStatus $status): string => $status->value);
    $awaiting = LedgerPosting::query()->where('status', LedgerPostingStatus::AwaitingMapping)->get();

    expect(app(AccountingIntegrationService::class)->isActive())->toBeTrue()
        ->and(AccountingAccountMapping::query()->where('role', LedgerAccountRole::BranchCash)->count())->toBe(5)
        ->and(AccountingAccountMapping::query()->where('role', LedgerAccountRole::Expense)->whereHasMorph('mappable', CostCode::class, fn($query) => $query->where('code', 'TRN-001'))->exists())->toBeFalse()
        ->and($statuses->keys()->sort()->values()->all())->toBe(['awaiting_mapping', 'blocked', 'posted', 'received'])
        ->and($statuses['blocked'])->toBe(1)
        ->and($statuses['received'])->toBe(1)
        ->and($awaiting->every(fn(LedgerPosting $posting): bool => $posting->receipt_id === null))->toBeTrue()
        ->and(LedgerPosting::query()->where('status', LedgerPostingStatus::Posted)->whereNull('journal_number')->exists())->toBeFalse()
        ->and(LedgerPosting::query()->whereHasMorph('sourceable', CashbookEntry::class, fn($query) => $query->where('reference', 'like', 'OB-%'))->exists())->toBeFalse();

    $reconciliation = LedgerReconciliation::query()->sole();
    $unsent = CashbookEntry::query()->findOrFail($reconciliation->differences[0]['cashbook_entry_id']);
    expect($reconciliation->status)->toBe(LedgerReconciliationStatus::Differences)
        ->and($reconciliation->differences[0]['type'])->toBe('never_sent')
        ->and(LedgerPosting::query()->where('sourceable_type', $unsent->getMorphClass())->where('sourceable_id', $unsent->id)->exists())->toBeFalse()
        ->and($reconciliation->totals['GHS']['posted_total'])->toBe($reconciliation->totals['GHS']['business_ledger_total'])
        ->and($reconciliation->account_totals)->not->toBeEmpty()
        ->and(collect($reconciliation->account_totals)->every(fn(array $account): bool => LedgerReconciliation::accountAgrees($account)))->toBeTrue()
        ->and(app(SettingsService::class)->getAccountingIntegrationSettings()['enabled'])->toBeTrue();

    $count = LedgerPosting::query()->count();
    app(DemoDataService::class)->seed();

    expect(LedgerPosting::query()->count())->toBe($count);
})->with([
    'on the 1st of a month' => ['2026-12-01 10:00'],
    'a week into a month' => ['2026-12-07 10:00'],
    'nearly two weeks into a month' => ['2026-12-13 10:00'],
    'in the middle of a month' => ['2026-12-16 10:00'],
]);
