<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\LedgerPostingStatus;
use App\Enums\Tenant\PermissionKey;
use App\Features\AccountingIntegration;
use App\Jobs\SendLedgerPostingToAccounting;
use App\Models\Tenant\LedgerPosting;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Pennant\Feature;

beforeEach(function () {
    $this->tenant->update(['idp_tenant_id' => (string) Str::uuid()]);
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => true, 'base_url' => 'https://acme.business.example.com', 'live_from' => null]);
});
afterEach(function () {
    Feature::for($this->tenant)->forget(AccountingIntegration::class);
});

test('the page lists journals with their status, Business journal and any problem', function () {
    LedgerPosting::factory()->create([
        'status' => LedgerPostingStatus::Posted,
        'journal_number' => 'JE-000041',
    ]);
    LedgerPosting::factory()->create([
        'status' => LedgerPostingStatus::AwaitingMapping,
        'last_error' => 'No Business account picked for expense under cost code FUEL.',
    ]);

    $response = $this->actingAs($this->user)->get(route('ledger-postings.index'));
    $postings = collect($response->assertOk()->inertiaProps('postings'))->keyBy('status');

    $response->assertInertia(fn(Assert $page) => $page->component('Tenant/Accounting/Postings'));
    expect($postings['posted'])->toMatchArray([
        'journalNumber' => 'JE-000041',
        'amount' => 'GHS 100.00',
        'lastError' => null,
    ])
        ->and($postings['awaiting_mapping'])->toMatchArray([
            'journalNumber' => null,
            'lastError' => 'No Business account picked for expense under cost code FUEL.',
        ])
        ->and(collect($response->inertiaProps('statuses'))->firstWhere('value', 'posted'))
        ->toBe(['value' => 'posted', 'label' => __('accounting.postings.statuses.posted')]);
});
test('each journal says whether it can be sent now, and only to someone who may manage the integration', function () {
    $waiting = LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Pending]);
    $held = LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Received, 'receipt_id' => (string) Str::uuid()]);

    $canRetry = fn() => collect($this->actingAs($this->user)->get(route('ledger-postings.index'))->inertiaProps('postings'))
        ->pluck('canRetry', 'id');

    expect($canRetry()[$waiting->id])->toBeTrue()
        ->and($canRetry()[$held->id])->toBeFalse();

    $this->role->revokePermissionTo(PermissionKey::ManageAccountingIntegration->value);

    expect($canRetry()[$waiting->id])->toBeFalse();
});
test('the summary counts the journals in each kind of trouble', function () {
    LedgerPosting::factory()->create(['status' => LedgerPostingStatus::AwaitingMapping]);
    LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Blocked]);
    LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Failed]);
    LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Unprepared]);

    $summary = collect($this->actingAs($this->user)->get(route('ledger-postings.index'))->inertiaProps('summary'))->keyBy('key');

    expect($summary['awaiting_mapping'])->toBe(['key' => 'awaiting_mapping', 'value' => 1, 'status' => 'awaiting_mapping'])
        ->and($summary['attention'])->toBe(['key' => 'attention', 'value' => 2, 'status' => 'blocked'])
        ->and($summary['review'])->toBe(['key' => 'review', 'value' => 1, 'status' => 'unprepared']);
});
test('the most recently recorded journal is listed first', function () {
    LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Posted, 'journal_number' => 'JE-000043', 'created_at' => now()->subDays(2)]);
    LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Posted, 'journal_number' => 'JE-000044', 'created_at' => now()->subDays(5)]);
    LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Posted, 'journal_number' => 'JE-000045', 'created_at' => now()->subDay()]);

    $postings = $this->actingAs($this->user)
        ->get(route('ledger-postings.index'))
        ->assertOk()
        ->inertiaProps('postings');

    expect(collect($postings)->pluck('journalNumber')->all())->toBe(['JE-000045', 'JE-000043', 'JE-000044']);
});
test('the page can be narrowed to one status', function () {
    LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Posted, 'journal_number' => 'JE-000041']);
    LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Blocked, 'journal_number' => 'JE-000042']);

    $this->actingAs($this->user)
        ->get(route('ledger-postings.index', ['status' => 'blocked']))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('status', 'blocked')
            ->where('postings', fn($postings) => collect($postings)->pluck('journalNumber')->all() === ['JE-000042']));
});
test('the page warns when the integration is switched off', function () {
    app(SettingsService::class)->setAccountingIntegrationSettings(['enabled' => false, 'base_url' => null, 'live_from' => null]);

    $this->actingAs($this->user)
        ->get(route('ledger-postings.index'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page->where('isActive', false));
});
test('the page needs the view ledger postings permission', function () {
    $this->role->revokePermissionTo(PermissionKey::ViewLedgerPostings->value);

    $this->actingAs($this->user)->get(route('ledger-postings.index'))->assertForbidden();
});
test('the page is hidden once a landlord has withdrawn the integration', function () {
    Feature::for($this->tenant)->deactivate(AccountingIntegration::class);

    $this->actingAs($this->user)->get(route('ledger-postings.index'))->assertNotFound();
});
test('a journal not yet with Business can be sent straight away', function () {
    config(['accounting-integration.queue_connection' => 'redis']);
    Queue::fake();
    $posting = LedgerPosting::factory()->create(['next_attempt_at' => now()->addHour(), 'last_error' => 'Business could not be reached.']);

    $this->actingAs($this->user)
        ->post(route('ledger-postings.retry', $posting))
        ->assertSessionHas('success', __('accounting.postings.retry_queued'));

    expect($posting->refresh()->next_attempt_at?->isFuture())->toBeFalse();
    Queue::assertPushed(SendLedgerPostingToAccounting::class, fn(SendLedgerPostingToAccounting $job): bool => $job->postingId === $posting->id);
});
test('a journal Business already holds is not sent again', function () {
    Queue::fake();
    $posting = LedgerPosting::factory()->create(['status' => LedgerPostingStatus::Received, 'receipt_id' => (string) Str::uuid()]);

    $this->actingAs($this->user)
        ->post(route('ledger-postings.retry', $posting))
        ->assertSessionHas('error', __('accounting.postings.cannot_retry'));

    Queue::assertNothingPushed();
});
test('sending a journal straight away needs the manage accounting integration permission', function () {
    $this->role->revokePermissionTo(PermissionKey::ManageAccountingIntegration->value);

    $this->actingAs($this->user)->post(route('ledger-postings.retry', LedgerPosting::factory()->create()))->assertForbidden();
});
test('the sidebar links to both screens while the integration is offered', function () {
    $links = ledgerMenuLinks($this->actingAs($this->user)->get(route('ledger-postings.index'))->inertiaProps('shell.menu'));

    expect($links)->toHaveKey(route('accounting-integration.edit'))
        ->and($links[route('ledger-postings.index')] ?? null)->toBe(__('navigation.ledger_postings'));
});
test('the sidebar drops both links once a landlord has withdrawn the integration', function () {
    Feature::for($this->tenant)->deactivate(AccountingIntegration::class);

    $links = ledgerMenuLinks($this->actingAs($this->user)->get(route('settings.index'))->assertOk()->inertiaProps('shell.menu'));

    expect($links)->not->toHaveKey(route('accounting-integration.edit'))
        ->and($links)->not->toHaveKey(route('ledger-postings.index'));
});

/**
 * Every link of the sidebar menu the page was sent, its URL to its label.
 *
 * @param list<array{items: list<array<string, mixed>>}> $menu
 *
 * @return array<string, string>
 */
function ledgerMenuLinks(array $menu): array
{
    $links = [];
    foreach ($menu as $section) {
        foreach ($section['items'] as $item) {
            foreach ($item['type'] === 'group' ? $item['links'] : [$item] as $link) {
                $links[$link['url']] = $link['label'];
            }
        }
    }

    return $links;
}
