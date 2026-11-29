<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Http\Controllers\Controller;
use App\Jobs\ReconcileLedgerPeriod;
use App\Models\Tenant;
use App\Models\Tenant\CashbookEntry;
use App\Models\Tenant\LedgerReconciliation;
use App\Services\AccountingIntegrationService;
use App\Services\SettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** One month's reconciliation of flow-ledger's journals with Business, and running it again on request. */
class LedgerReconciliationController extends Controller
{
    /** How many months back the page offers. */
    private const int MONTHS_SHOWN = 12;

    public function __construct(
        private readonly AccountingIntegrationService $integration,
        private readonly SettingsService $settings,
    ) {}

    public function show(Request $request): View
    {
        abort_unless($this->integration->isOffered(), 404);

        $months = $this->months();
        $month = $this->month($request) ?? $months[0];
        $reconciliation = LedgerReconciliation::query()->whereDate('period', $month->toDateString())->first();
        $entryIds = collect($reconciliation->differences ?? [])->pluck('cashbook_entry_id')->filter()->all();

        return view('tenant.accounting.reconciliation', [
            'month' => $month,
            'months' => $months,
            'reconciliation' => $reconciliation,
            'entries' => CashbookEntry::query()->with('cashbook')->whereIn('id', $entryIds)->get()->keyBy('id'),
            'isActive' => $this->integration->isActive(),
            'hasQueueWorker' => $this->integration->hasQueueWorker(),
        ]);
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
