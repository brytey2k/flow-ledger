<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Enums\Tenant\LedgerReconciliationStatus;
use App\Enums\Tenant\PermissionKey;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\Tenant\LedgerReconciliationShowProps;
use App\Http\Inertia\Data\Tenant\ReconciliationAccountTotalData;
use App\Http\Inertia\Data\Tenant\ReconciliationCurrencyTotalData;
use App\Http\Inertia\Data\Tenant\ReconciliationDifferenceData;
use App\Http\Inertia\Data\Tenant\ReconciliationNoticeData;
use App\Http\Inertia\Data\Tenant\ReconciliationReportData;
use App\Jobs\ReconcileLedgerPeriod;
use App\Models\Tenant;
use App\Models\Tenant\CashbookEntry;
use App\Models\Tenant\LedgerReconciliation;
use App\Models\Tenant\User;
use App\Services\AccountingIntegrationService;
use App\Services\SettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** One month's reconciliation of flow-ledger's journals with Business, and running it again on request. */
class LedgerReconciliationController extends Controller
{
    /** How many months back the page offers. */
    private const int MONTHS_SHOWN = 12;

    public function __construct(
        private readonly AccountingIntegrationService $integration,
        private readonly SettingsService $settings,
    ) {}

    public function show(Request $request, #[CurrentUser] User $user): Response
    {
        abort_unless($this->integration->isOffered(), 404);

        $months = $this->months();
        $month = $this->month($request) ?? $months[0];
        $reconciliation = LedgerReconciliation::query()->whereDate('period', $month->toDateString())->first();
        $isActive = $this->integration->isActive();

        $monthOptions = [];
        foreach ($months as $option) {
            $monthOptions[] = new OptionData(value: $option->format('Y-m'), label: $option->translatedFormat('F Y'));
        }

        return Inertia::render('Tenant/Accounting/Reconciliation', new LedgerReconciliationShowProps(
            months: $monthOptions,
            month: $month->format('Y-m'),
            notice: $this->notice($reconciliation, $month, $isActive),
            report: $reconciliation === null || $reconciliation->status === LedgerReconciliationStatus::Failed ? null : $this->report($reconciliation),
            canReconcile: $user->can(PermissionKey::ManageAccountingIntegration->value),
            reconcileAvailable: $isActive && $this->integration->hasQueueWorker(),
        ));
    }

    public function reconcile(Request $request): RedirectResponse
    {
        abort_unless($this->integration->isOffered(), 404);

        $month = $this->month($request) ?? CarbonImmutable::now()->startOfMonth();
        $back = redirect()->route('ledger-postings.reconciliation', ['month' => $month->format('Y-m')]);

        if (! $this->integration->isActive()) {
            return $back->with('error', __('accounting.reconciliation.not_active'));
        }
        if (! $this->integration->hasQueueWorker()) {
            return $back->with('error', __('accounting.reconciliation.runs_nightly'));
        }

        $tenant = tenant();
        assert($tenant instanceof Tenant);
        ReconcileLedgerPeriod::dispatch($tenant->tenantId(), $month->format('Y-m'))
            ->onConnection(config()->string('accounting-integration.queue_connection'))
            ->onQueue(config()->string('accounting-integration.queue'));

        return $back->with('success', __('accounting.reconciliation.queued'));
    }

    /**
     * How the month's last run went, in the colour the page draws it.
     *
     * @param LedgerReconciliation|null $reconciliation
     * @param CarbonImmutable $month
     * @param bool $isActive
     */
    private function notice(LedgerReconciliation|null $reconciliation, CarbonImmutable $month, bool $isActive): ReconciliationNoticeData
    {
        $monthLabel = $month->translatedFormat('F Y');

        [$tone, $message] = match (true) {
            ! $isActive => ['warning', __('accounting.reconciliation.not_active')],
            $reconciliation === null => ['info', __('accounting.reconciliation.not_run', ['month' => $monthLabel])],
            $reconciliation->status === LedgerReconciliationStatus::Failed => ['danger', (string) $reconciliation->error],
            $reconciliation->status === LedgerReconciliationStatus::Matched => ['success', __('accounting.reconciliation.matched', ['month' => $monthLabel])],
            default => ['warning', trans_choice('accounting.reconciliation.differences_found', $reconciliation->difference_count, ['count' => $reconciliation->difference_count, 'month' => $monthLabel])],
        };

        return new ReconciliationNoticeData(
            tone: $tone,
            message: $message,
            ranAt: $reconciliation === null ? null : (string) __('accounting.reconciliation.ran_at', ['time' => $reconciliation->ran_at->diffForHumans()]),
        );
    }

    /** The totals, account totals and differences a completed run found, with sums formatted as the page shows them. */
    private function report(LedgerReconciliation $reconciliation): ReconciliationReportData
    {
        $money = static fn(string|null $amount): string => $amount === null ? '—' : number_format((float) $amount, 2);
        $amount = static fn(string|null $currency, string|null $value): string => $value === null ? '—' : trim($currency . ' ' . $money($value));

        $totals = [];
        foreach ($reconciliation->totals as $currency => $currencyTotals) {
            $ledgerTotal = $currencyTotals['business_ledger_total'] ?? '0.00';
            $totals[] = new ReconciliationCurrencyTotalData(
                currency: (string) $currency,
                total: $money($currencyTotals['total']),
                journals: $currencyTotals['journals'],
                businessTotal: $money($currencyTotals['business_total']),
                businessJournals: $currencyTotals['business_journals'],
                postedTotal: $money($currencyTotals['posted_total']),
                businessLedgerTotal: $money($ledgerTotal),
                ledgerAgrees: bccomp($currencyTotals['posted_total'], $ledgerTotal, 2) === 0,
            );
        }

        $accounts = [];
        foreach ($reconciliation->account_totals as $account) {
            $accounts[] = new ReconciliationAccountTotalData(
                account: $account['account'],
                currency: $account['currency'],
                debitTotal: $money($account['debit_total']),
                businessDebitTotal: $money($account['business_debit_total']),
                creditTotal: $money($account['credit_total']),
                businessCreditTotal: $money($account['business_credit_total']),
                agrees: LedgerReconciliation::accountAgrees($account),
            );
        }

        $entryIds = collect($reconciliation->differences)->pluck('cashbook_entry_id')->filter()->all();
        $entries = CashbookEntry::query()->with('cashbook')->whereIn('id', $entryIds)->get()->keyBy('id');

        $differences = [];
        foreach ($reconciliation->differences as $difference) {
            $entry = $difference['cashbook_entry_id'] !== null ? $entries->get($difference['cashbook_entry_id']) : null;
            $differences[] = new ReconciliationDifferenceData(
                type: $difference['type'],
                date: $difference['date'] !== null ? CarbonImmutable::parse($difference['date']) : null,
                entryDescription: $entry?->description,
                entryReference: $entry?->reference ?: null,
                entryBranchId: $entry?->cashbook->branch_id,
                account: $difference['account'] ?? null,
                externalId: $difference['external_id'],
                hasPosting: $difference['posting_id'] !== null,
                flowLedgerAmount: $amount($difference['currency'], $difference['flow_ledger_amount']),
                businessAmount: $amount($difference['currency'], $difference['business_amount']),
            );
        }

        return new ReconciliationReportData(
            totals: $totals,
            correctedCount: $reconciliation->corrected_count,
            unsentCount: $reconciliation->unsent_count,
            accounts: $accounts,
            differences: $differences,
            differenceCount: $reconciliation->difference_count,
        );
    }

    /** The month asked for, if it is one of the months offered. */
    private function month(Request $request): CarbonImmutable|null
    {
        $asked = $request->input('month');

        return collect($this->months())->first(fn(CarbonImmutable $month): bool => $month->format('Y-m') === $asked);
    }

    /**
     * This month and those before it, back to the go-live month or a year at most, newest first.
     *
     * @return non-empty-list<CarbonImmutable>
     */
    private function months(): array
    {
        $liveFrom = $this->settings->getAccountingIntegrationSettings()['live_from'];
        $earliest = $liveFrom === null ? null : CarbonImmutable::parse($liveFrom)->startOfMonth();
        $months = [CarbonImmutable::now()->startOfMonth()];

        while (count($months) < self::MONTHS_SHOWN) {
            $previous = end($months)->subMonth();
            if ($earliest !== null && $previous->lt($earliest)) {
                break;
            }
            $months[] = $previous;
        }

        return $months;
    }
}
