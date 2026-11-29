<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Enums\Tenant\LedgerPostingStatus;
use App\Enums\Tenant\LedgerReconciliationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexFilterRequest;
use App\Models\Tenant\LedgerPosting;
use App\Models\Tenant\LedgerReconciliation;
use App\Services\AccountingIntegrationService;
use App\Services\LedgerDeliveryService;
use App\Services\LedgerPostingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LedgerPostingsController extends Controller
{
    public function __construct(private readonly AccountingIntegrationService $integration) {}

    public function index(IndexFilterRequest $request): View
    {
        abort_unless($this->integration->isOffered(), 404);

        $filters = $request->filters();
        $status = LedgerPostingStatus::tryFrom($filters['status'] ?? '');
        $search = $filters['q'] ?? null;

        $postings = LedgerPosting::query()
            ->when($status !== null, fn(Builder $query) => $query->where('status', $status))
            ->when($search !== null, fn(Builder $query) => $query->where(fn(Builder $query) => $query
                ->where('external_id', 'ilike', "%{$search}%")
                ->orWhere('journal_number', 'ilike', "%{$search}%")
                ->orWhereRaw("source_snapshot->>'description' ilike ?", ["%{$search}%"])
                ->orWhereRaw("source_snapshot->>'reference' ilike ?", ["%{$search}%"])))
            ->latest()
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $counts = LedgerPosting::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('tenant.accounting.postings', [
            'postings' => $postings,
            'filters' => $filters,
            'statuses' => LedgerPostingStatus::cases(),
            'counts' => $counts,
            'stalePending' => LedgerPosting::query()->where('status', LedgerPostingStatus::Pending)->whereNull('receipt_id')->where('created_at', '<', now()->subHour())->count(),
            'isActive' => $this->integration->isActive(),
            // The newest of this month and last that disagreed with Business, or couldn't read it.
            'reconciliationAlert' => LedgerReconciliation::query()
                ->whereDate('period', '>=', now()->startOfMonth()->subMonth()->toDateString())
                ->where('status', '!=', LedgerReconciliationStatus::Matched)
                ->latest('period')
                ->first(),
        ]);
    }

    /**
     * Sends a journal that hasn't reached Business yet straight away, instead of waiting for its next attempt. A
     * journal that couldn't be prepared is built again first.
     *
     * @param LedgerPosting $ledgerPosting
     * @param LedgerDeliveryService $delivery
     * @param LedgerPostingService $postings
     */
    public function retry(LedgerPosting $ledgerPosting, LedgerDeliveryService $delivery, LedgerPostingService $postings): RedirectResponse
    {
        abort_unless($this->integration->isOffered(), 404);

        $back = redirect()->back(fallback: route('ledger-postings.index'));
        if (! $ledgerPosting->canBeSentNow()) {
            return $back->with('error', __('accounting.postings.cannot_retry'));
        }

        if ($ledgerPosting->status === LedgerPostingStatus::Unprepared && ! $postings->prepareAgain($ledgerPosting)) {
            return $back->with('error', __('accounting.postings.still_unprepared'));
        }

        $ledgerPosting->update(['next_attempt_at' => now()]);
        $delivery->queue($ledgerPosting);

        return $back->with('success', __('accounting.postings.retry_queued'));
    }
}
