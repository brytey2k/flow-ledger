<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\PermissionKey;
use App\Http\Inertia\Data\Tenant\DashboardCountRowData;
use App\Http\Inertia\Data\Tenant\DashboardSpendRowData;
use App\Models\Tenant\CashBalanceThreshold;
use App\Models\Tenant\Cashbook;
use App\Models\Tenant\Currency;
use Illuminate\Support\Facades\App;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Gives the test's branch a cashbook holding 450.00 against an alert threshold of 1,000.00.
 *
 * @param object $test
 */
function branchBelowCashThreshold(object $test): Currency
{
    $currency = Currency::factory()->create(['symbol' => '₵']);
    $test->branch->update([
        'name' => 'Operations',
        'currency_id' => $currency->id,
    ]);
    Cashbook::create([
        'branch_id' => $test->branch->id,
        'currency_id' => $currency->id,
        'balance' => 450.00,
    ]);
    CashBalanceThreshold::factory()->create([
        'branch_id' => $test->branch->id,
        'threshold_amount' => 1000.00,
        'notification_user_ids' => [$test->user->id],
    ]);

    return $currency;
}

test('dashboard renders the inertia page with its figures', function () {
    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Tenant/Dashboard/Index')
            ->has('today')
            ->where('summary.pendingApprovals', 0)
            ->where('summary.pendingDisbursements', 0)
            ->where('summary.disbursedTotal30d', '0.00')
            ->where('summary.requestsCreated30d', 0)
            ->where('summary.overdueAdvances', 0)
            ->where('summary.sendBackRate30d', '0.0')
            ->where('workload', ['draftRequests' => 0, 'inWorkflowRequests' => 0, 'draftRetirements' => 0])
            ->where('approvalAging', [
                ['label' => '0-3 days', 'count' => 0],
                ['label' => '4-7 days', 'count' => 0],
                ['label' => '8+ days', 'count' => 0],
            ])
            ->where('monthlySpend', [])
            ->where('topSpendingBranches', []));
});

test('dashboard shows low cash balance widget for branches below threshold', function () {
    branchBelowCashThreshold($this);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Tenant/Dashboard/Index')
            ->has('lowCashBranches', 1)
            ->where('lowCashBranches.0', [
                'id' => $this->branch->id,
                'name' => 'Operations',
                'currencySymbol' => '₵',
                'balance' => '450.00',
                'threshold' => '1,000.00',
            ]));
});

test('dashboard hides low cash balance widget for users without settings permission', function () {
    $this->role->revokePermissionTo(PermissionKey::AccessSettings->value);
    branchBelowCashThreshold($this);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Tenant/Dashboard/Index')
            ->where('lowCashBranches', []));
});

test('approval aging buckets are labelled in the page language', function () {
    App::setLocale('fr');

    expect(DashboardCountRowData::fromAgingBucket(['bucket' => '0-3 days', 'count' => 2]))
        ->label->toBe('0 à 3 jours')
        ->count->toBe(2)
        ->and(DashboardCountRowData::fromAgingBucket(['bucket' => '8+ days', 'count' => 1])->label)->toBe('8 jours et plus');
});

test('monthly spend months are labelled in the page language', function () {
    $row = ['month' => '2026-10', 'month_label' => 'Oct 2026', 'total' => 19330.0, 'count' => 5];

    expect(DashboardSpendRowData::fromMonth($row))
        ->label->toBe('Oct 2026')
        ->total->toBe('19,330.00')
        ->count->toBe(5);

    App::setLocale('fr');

    expect(DashboardSpendRowData::fromMonth($row)->label)->toBe('oct. 2026');
});
