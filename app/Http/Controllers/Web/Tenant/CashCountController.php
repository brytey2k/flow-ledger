<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\PaginationData;
use App\Http\Inertia\Data\Tenant\CashbookBranchData;
use App\Http\Inertia\Data\Tenant\CashbookCurrencyData;
use App\Http\Inertia\Data\Tenant\CashCountAbilities;
use App\Http\Inertia\Data\Tenant\CashCountCreateProps;
use App\Http\Inertia\Data\Tenant\CashCountData;
use App\Http\Inertia\Data\Tenant\CashCountDenominationData;
use App\Http\Inertia\Data\Tenant\CashCountFiltersData;
use App\Http\Inertia\Data\Tenant\CashCountItemData;
use App\Http\Inertia\Data\Tenant\CashCountShowProps;
use App\Http\Inertia\Data\Tenant\CashCountsIndexProps;
use App\Http\Requests\IndexFilterRequest;
use App\Http\Requests\Tenant\CashCountStoreRequest;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Cashbook;
use App\Models\Tenant\CashCount;
use App\Models\Tenant\CashCountItem;
use App\Repositories\CashCountRepository;
use App\Repositories\CurrencyDenominationRepository;
use App\Services\BranchScopeService;
use App\Services\CashbookService;
use App\Services\CashCountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CashCountController extends Controller
{
    public function __construct(
        private readonly CashCountRepository $repository,
        private readonly CurrencyDenominationRepository $denominationRepository,
        private readonly CashCountService $service,
        private readonly BranchScopeService $branchScope,
        private readonly CashbookService $cashbookService,
    ) {}

    public function index(Branch $branch, IndexFilterRequest $request): Response
    {
        /** @var \App\Models\Tenant\User $user */
        $user = $request->user();
        abort_unless(in_array($branch->id, $this->branchScope->allowedBranchIds($user), true), 403);

        $cashbook = $this->getCashbook($branch);
        $filters = $request->filters();
        $cashCounts = $this->repository->paginatedForCashbook($cashbook, filters: $filters);

        return Inertia::render('Tenant/CashCount/Index', new CashCountsIndexProps(
            branch: CashbookBranchData::fromModel($branch),
            currency: CashbookCurrencyData::fromModel($cashbook->currency),
            cashCounts: array_values($cashCounts->getCollection()->map(CashCountData::fromModel(...))->all()),
            pagination: PaginationData::fromPaginator($cashCounts),
            filters: new CashCountFiltersData(
                query: $filters['q'] ?? null,
                dateFrom: $filters['date_from'] ?? null,
                dateTo: $filters['date_to'] ?? null,
            ),
            can: CashCountAbilities::for($user),
        ));
    }

    public function create(Branch $branch, Request $request): RedirectResponse|Response
    {
        /** @var \App\Models\Tenant\User $user */
        $user = $request->user();
        abort_unless(in_array($branch->id, $this->branchScope->allowedBranchIds($user), true), 403);

        $cashbook = $this->getCashbook($branch);
        $currency = $cashbook->currency;

        $denominations = $this->denominationRepository->allForCurrency($currency);

        if ($denominations->isEmpty()) {
            return redirect()
                ->route('cashbook.index', $branch)
                ->with('warning', __('flash.cash_count.no_denominations'));
        }

        return Inertia::render('Tenant/CashCount/Create', new CashCountCreateProps(
            branch: CashbookBranchData::fromModel($branch),
            currency: CashbookCurrencyData::fromModel($currency),
            balance: (float) $cashbook->balance,
            formattedBalance: number_format((float) $cashbook->balance, 2),
            denominations: array_values($denominations->map(CashCountDenominationData::fromModel(...))->all()),
        ));
    }

    public function store(CashCountStoreRequest $request, Branch $branch): RedirectResponse
    {
        /** @var \App\Models\Tenant\User $user */
        $user = $request->user();
        abort_unless(in_array($branch->id, $this->branchScope->allowedBranchIds($user), true), 403);

        $cashbook = $this->getCashbook($branch);
        $cashCount = $this->service->store($cashbook, $request->toDto(), $user);

        return redirect()
            ->route('cash-count.show', [$branch, $cashCount])
            ->with('success', __('flash.cash_count.created'));
    }

    public function show(Branch $branch, CashCount $cashCount, Request $request): Response
    {
        /** @var \App\Models\Tenant\User $user */
        $user = $request->user();
        abort_unless(in_array($branch->id, $this->branchScope->allowedBranchIds($user), true), 403);

        $cashbook = $this->getCashbook($branch);
        abort_unless($cashCount->cashbook_id === $cashbook->id, 403);

        $cashCount->load(['countedBy', 'items.denomination']);

        return Inertia::render('Tenant/CashCount/Show', new CashCountShowProps(
            branch: CashbookBranchData::fromModel($branch),
            currency: CashbookCurrencyData::fromModel($cashbook->currency),
            cashCount: CashCountData::fromModel($cashCount),
            items: array_values($cashCount->items
                ->sortBy(fn(CashCountItem $item): float => (float) $item->denomination_value)
                ->map(CashCountItemData::fromModel(...))
                ->all()),
            can: CashCountAbilities::for($user),
        ));
    }

    public function destroy(Branch $branch, CashCount $cashCount, Request $request): RedirectResponse
    {
        /** @var \App\Models\Tenant\User $user */
        $user = $request->user();
        abort_unless(in_array($branch->id, $this->branchScope->allowedBranchIds($user), true), 403);

        $cashbook = $this->getCashbook($branch);
        abort_unless($cashCount->cashbook_id === $cashbook->id, 403);

        $this->service->delete($cashCount, $user);

        return redirect()
            ->route('cash-count.index', $branch)
            ->with('success', __('flash.cash_count.deleted'));
    }

    private function getCashbook(Branch $branch): Cashbook
    {
        return $this->cashbookService->getOrCreateForBranch($branch);
    }
}
