<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Enums\Tenant\LedgerPostingStatus;
use App\Enums\Tenant\LedgerReconciliationStatus;
use App\Enums\Tenant\PermissionKey;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\PaginationData;
use App\Http\Inertia\Data\Tenant\LedgerPostingData;
use App\Http\Inertia\Data\Tenant\LedgerPostingsIndexProps;
use App\Http\Inertia\Data\Tenant\LedgerPostingSummaryTileData;
use App\Http\Inertia\Data\Tenant\LedgerReconciliationAlertData;
use App\Http\Requests\IndexFilterRequest;
use App\Models\Tenant\LedgerPosting;
use App\Models\Tenant\LedgerReconciliation;
use App\Models\Tenant\User;
use App\Services\AccountingIntegrationService;
use App\Services\LedgerDeliveryService;
use App\Services\LedgerPostingService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class LedgerPostingsController extends Controller
{
    public function __construct(private readonly AccountingIntegrationService $integration) {}

    public function index(IndexFilterRequest $request, #[CurrentUser] User $user): Response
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
        $count = static fn(LedgerPostingStatus ...$statuses): int => array_sum(array_map(
            static fn(LedgerPostingStatus $status): int => is_numeric($counts[$status->value] ?? null) ? (int) $counts[$status->value] : 0,
            $statuses,
        ));
        $isActive = $this->integration->isActive();
        $mayRetry = $isActive && $user->can(PermissionKey::ManageAccountingIntegration->value);

        // The newest of this month and last that disagreed with Business, or couldn't read it.
        $reconciliationAlert = LedgerReconciliation::query()
            ->whereDate('period', '>=', now()->startOfMonth()->subMonth()->toDateString())
            ->where('status', '!=', LedgerReconciliationStatus::Matched)
            ->latest('period')
            ->first();

        $statuses = [];
        foreach (LedgerPostingStatus::cases() as $case) {
            $statuses[] = new OptionData(value: $case->value, label: __('accounting.postings.statuses.' . $case->value));
        }

        return Inertia::render('Tenant/Accounting/Postings', new LedgerPostingsIndexProps(
            postings: array_values(array_map(
                static fn(LedgerPosting $posting): LedgerPostingData => LedgerPostingData::fromModel($posting, $mayRetry),
                $postings->items(),
            )),
            pagination: PaginationData::fromPaginator($postings),
            summary: [
                new LedgerPostingSummaryTileData('awaiting_mapping', $count(LedgerPostingStatus::AwaitingMapping), LedgerPostingStatus::AwaitingMapping),
                new LedgerPostingSummaryTileData(
                    'stale',
                    LedgerPosting::query()->where('status', LedgerPostingStatus::Pending)->whereNull('receipt_id')->where('created_at', '<', now()->subHour())->count(),
                    LedgerPostingStatus::Pending,
                ),
                new LedgerPostingSummaryTileData('attention', $count(LedgerPostingStatus::Blocked, LedgerPostingStatus::Failed), LedgerPostingStatus::Blocked),
                new LedgerPostingSummaryTileData(
                    'review',
                    $count(LedgerPostingStatus::Unprepared, LedgerPostingStatus::Conflict, LedgerPostingStatus::Invalid, LedgerPostingStatus::Rejected),
                    $count(LedgerPostingStatus::Unprepared) > 0 ? LedgerPostingStatus::Unprepared : LedgerPostingStatus::Conflict,
                ),
            ],
            statuses: $statuses,
            query: $search,
            status: $filters['status'] ?? null,
            isActive: $isActive,
            reconciliationAlert: $reconciliationAlert === null ? null : new LedgerReconciliationAlertData(
                month: $reconciliationAlert->period->format('Y-m'),
                label: $reconciliationAlert->period->translatedFormat('F Y'),
            ),
            canManage: $user->can(PermissionKey::ManageAccountingIntegration->value),
        ));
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
