<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Models\Tenant\Cashbook;
use App\Models\Tenant\CashbookEntry;
use App\Models\Tenant\CostCode;
use App\Models\Tenant\Currency;
use App\Models\Tenant\LedgerPosting;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\PaymentRequestItem;
use App\Models\Tenant\RetirementRequest;
use App\Models\Tenant\RetirementRequestItem;
use App\Services\LedgerJournalBuilder;
use App\Support\Money;

function journalsForBuilderTest(): LedgerJournalBuilder
{
    return app(LedgerJournalBuilder::class);
}
/**
 * @param array<string, mixed> $snapshot
 */
function expectBalancedForBuilderTest(array $snapshot): void
{
    $total = fn(string $side): string => Money::sum(array_map(
        fn(array $line): string => $line['amount'],
        array_filter($snapshot['lines'], fn(array $line): bool => $line['side'] === $side),
    ));

    expect($total('debit'))->toBe($total('credit'));
}
/**
 * @param array<string, mixed> $snapshot
 *
 * @return list<array{0: string, 1: string, 2: string}> role, side and amount of each line
 */
function linesOfForBuilderTest(array $snapshot): array
{
    return array_map(fn(array $line): array => [$line['role'], $line['side'], $line['amount']], $snapshot['lines']);
}
function advanceForBuilderTest(string $total): PaymentRequest
{
    return PaymentRequest::factory()->advance()->create([
        'status' => 'disbursed',
        'branch_id' => test()->branch->id,
        'currency_id' => Currency::factory()->create(['short_name' => 'ghs'])->id,
        'total_amount' => $total,
    ]);
}
/**
 * @param string $advance
 * @param list<array{0: CostCode, 1: string}> $items cost code and amount of each item
 * @param string $differenceType
 * @param string $difference
 * @param bool $noMoneySpent
 */
function settledRetirementForBuilderTest(string $advance, array $items, string $differenceType, string $difference, bool $noMoneySpent = false): RetirementRequest
{
    $retirement = RetirementRequest::factory()->create([
        'payment_request_id' => advanceForBuilderTest($advance)->id,
        'status' => 'settled',
        'total_amount_expended' => Money::sum(array_column($items, 1)),
        'difference_type' => $differenceType,
        'difference_amount' => $difference,
        'no_money_spent' => $noMoneySpent,
    ]);

    foreach ($items as [$costCode, $amount]) {
        RetirementRequestItem::factory()->create(['retirement_request_id' => $retirement->id, 'cost_code_id' => $costCode->id, 'amount' => $amount]);
    }

    return $retirement;
}
test('an expense debits each cost code once and credits the branch cash', function () {
    [$fuel, $stationery] = CostCode::factory()->count(2)->create();
    $request = PaymentRequest::factory()->expense()->create([
        'status' => 'disbursed',
        'branch_id' => $this->branch->id,
        'currency_id' => Currency::factory()->create(['short_name' => 'ghs'])->id,
        'total_amount' => '170.30',
    ]);
    PaymentRequestItem::factory()->create(['payment_request_id' => $request->id, 'cost_code_id' => $fuel->id, 'amount' => '100.10']);
    PaymentRequestItem::factory()->create(['payment_request_id' => $request->id, 'cost_code_id' => $stationery->id, 'amount' => '50.00']);
    PaymentRequestItem::factory()->create(['payment_request_id' => $request->id, 'cost_code_id' => $fuel->id, 'amount' => '20.20']);

    $journal = journalsForBuilderTest()->disbursement($request);

    expect(linesOfForBuilderTest($journal))->toBe([
        ['expense', 'debit', '120.30'],
        ['expense', 'debit', '50.00'],
        ['branch_cash', 'credit', '170.30'],
    ])
        ->and($journal['lines'][0]['cost_code_id'])->toBe($fuel->id)
        ->and($journal['lines'][0]['description'])->toBe("{$fuel->code} {$fuel->name}")
        ->and($journal['lines'][2]['branch_id'])->toBe($this->branch->id)
        ->and($journal['currency'])->toBe('GHS')
        ->and($journal['date'])->toBe(today()->toDateString())
        ->and($journal['reference'])->toBe("Payment request #{$request->id}");
    expectBalancedForBuilderTest($journal);
});
test('an expense item whose cost code was deleted goes to uncoded expense', function () {
    $request = PaymentRequest::factory()->expense()->create(['branch_id' => $this->branch->id, 'total_amount' => '40.00']);
    PaymentRequestItem::factory()->create(['payment_request_id' => $request->id, 'cost_code_id' => null, 'amount' => '40.00']);

    expect(linesOfForBuilderTest(journalsForBuilderTest()->disbursement($request)))->toBe([
        ['uncoded_expense', 'debit', '40.00'],
        ['branch_cash', 'credit', '40.00'],
    ]);
});
test('an advance moves cash to staff advances', function () {
    $request = advanceForBuilderTest('500.00');

    $journal = journalsForBuilderTest()->disbursement($request);

    expect(linesOfForBuilderTest($journal))->toBe([
        ['staff_advances', 'debit', '500.00'],
        ['branch_cash', 'credit', '500.00'],
    ]);
});
test('a retirement that overspent the advance pays the difference from branch cash', function () {
    [$fuel, $stationery] = CostCode::factory()->count(2)->create();
    $retirement = settledRetirementForBuilderTest('500.00', [[$fuel, '400.00'], [$stationery, '200.00']], 'pay_to_staff', '100.00');

    $journal = journalsForBuilderTest()->settlement($retirement);

    expect(linesOfForBuilderTest($journal))->toBe([
        ['expense', 'debit', '400.00'],
        ['expense', 'debit', '200.00'],
        ['staff_advances', 'credit', '500.00'],
        ['branch_cash', 'credit', '100.00'],
    ])
        ->and($journal['currency'])->toBe('GHS')
        ->and($journal['reference'])->toBe("Retirement #{$retirement->id}");
    expectBalancedForBuilderTest($journal);
});
test('a retirement that underspent the advance takes the refund into branch cash', function () {
    $retirement = settledRetirementForBuilderTest('500.00', [[CostCode::factory()->create(), '300.00']], 'refund_to_company', '200.00');

    $journal = journalsForBuilderTest()->settlement($retirement);

    expect(linesOfForBuilderTest($journal))->toBe([
        ['expense', 'debit', '300.00'],
        ['staff_advances', 'credit', '500.00'],
        ['branch_cash', 'debit', '200.00'],
    ]);
    expectBalancedForBuilderTest($journal);
});
test('a retirement that spent the advance exactly moves no cash', function () {
    $retirement = settledRetirementForBuilderTest('500.00', [[CostCode::factory()->create(), '500.00']], 'nil', '0.00');

    expect(linesOfForBuilderTest(journalsForBuilderTest()->settlement($retirement)))->toBe([
        ['expense', 'debit', '500.00'],
        ['staff_advances', 'credit', '500.00'],
    ]);
});
test('a retirement with no money spent returns the whole advance to branch cash', function () {
    $retirement = settledRetirementForBuilderTest('500.00', [], 'refund_to_company', '500.00', noMoneySpent: true);

    expect(linesOfForBuilderTest(journalsForBuilderTest()->settlement($retirement)))->toBe([
        ['staff_advances', 'credit', '500.00'],
        ['branch_cash', 'debit', '500.00'],
    ]);
});
test('a manual receipt brings cash in from clearing on its entry date', function () {
    $cashbook = Cashbook::factory()->create(['branch_id' => $this->branch->id, 'currency_id' => Currency::factory()->create(['short_name' => 'usd'])->id]);
    $entry = CashbookEntry::create([
        'cashbook_id' => $cashbook->id,
        'type' => 'debit',
        'amount' => '75.50',
        'description' => 'Manual receipt',
        'entry_date' => '2026-11-20',
        'reference' => 'BANK-77',
    ]);

    $journal = journalsForBuilderTest()->manualReceipt($entry);

    expect(linesOfForBuilderTest($journal))->toBe([
        ['branch_cash', 'debit', '75.50'],
        ['cash_clearing', 'credit', '75.50'],
    ])
        ->and($journal['date'])->toBe('2026-11-20')
        ->and($journal['currency'])->toBe('USD')
        ->and($journal['reference'])->toBe('BANK-77');
});
test('a reversal repeats every line on the opposite side, dated today', function () {
    $original = LedgerPosting::factory()->create();

    $reversal = journalsForBuilderTest()->reversal($original);

    expect(linesOfForBuilderTest($reversal))->toBe([
        ['staff_advances', 'credit', '100.00'],
        ['branch_cash', 'debit', '100.00'],
    ])
        ->and($reversal['lines'][1]['branch_id'])->toBe(1)
        ->and($reversal['date'])->toBe(today()->toDateString())
        ->and($reversal['description'])->toBe('Reversal of Disbursement of payment request')
        ->and($reversal['currency'])->toBe('GHS');
});
