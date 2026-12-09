<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\PaginationData;
use App\Http\Inertia\Data\Tenant\CashbookAbilities;
use App\Http\Inertia\Data\Tenant\CashbookBranchData;
use App\Http\Inertia\Data\Tenant\CashbookBranchesProps;
use App\Http\Inertia\Data\Tenant\CashbookBranchRowData;
use App\Http\Inertia\Data\Tenant\CashbookCreateProps;
use App\Http\Inertia\Data\Tenant\CashbookCurrencyData;
use App\Http\Inertia\Data\Tenant\CashbookEntryData;
use App\Http\Inertia\Data\Tenant\CashbookFiltersData;
use App\Http\Inertia\Data\Tenant\CashbookIndexProps;
use App\Http\Requests\Tenant\ManualReceiptStoreRequest;
use App\Models\Tenant\Branch;
use App\Models\Tenant\CashbookEntry;
use App\Repositories\BranchRepository;
use App\Repositories\CashbookRepository;
use App\Services\BranchScopeService;
use App\Services\CashbookService;
use App\Support\CsvSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CashbookController extends Controller
{
    public function __construct(
        private readonly CashbookRepository $repository,
        private readonly BranchRepository $branchRepository,
        private readonly CashbookService $service,
        private readonly BranchScopeService $branchScope,
    ) {}

    public function branches(Request $request): Response
    {
        /** @var \App\Models\Tenant\User $user */
        $user = $request->user();
        $allowedBranchIds = $this->branchScope->allowedBranchIds($user);
        $branches = $this->branchRepository->allWithCashbook()->filter(
            fn(Branch $branch) => in_array($branch->id, $allowedBranchIds, true),
        );

        return Inertia::render('Tenant/Cashbook/Branches', new CashbookBranchesProps(
            branches: array_values($branches->map(CashbookBranchRowData::fromModel(...))->all()),
        ));
    }

    public function index(Branch $branch, Request $request): Response
    {
        /** @var \App\Models\Tenant\User $user */
        $user = $request->user();
        abort_unless(in_array($branch->id, $this->branchScope->allowedBranchIds($user), true), 403);

        $cashbook = $this->service->getOrCreateForBranch($branch);

        /** @var array{type?: string, date_from?: string, date_to?: string, description?: string, amount_min?: string, amount_max?: string} $filters */
        $filters = $request->only(['type', 'date_from', 'date_to', 'description', 'amount_min', 'amount_max']);
        $entries = $this->repository->paginatedEntriesForCashbook($cashbook, $filters);

        return Inertia::render('Tenant/Cashbook/Index', new CashbookIndexProps(
            branch: CashbookBranchData::fromModel($branch),
            currency: CashbookCurrencyData::fromModel($cashbook->currency),
            balance: number_format((float) $cashbook->balance, 2),
            entries: array_values($entries->getCollection()->map(CashbookEntryData::fromModel(...))->all()),
            pagination: PaginationData::fromPaginator($entries),
            filters: CashbookFiltersData::fromArray($filters),
            exportUrl: route('cashbook.export', array_merge(['branch' => $branch->id], array_filter($filters))),
            today: today()->toDateString(),
            can: CashbookAbilities::for($user),
        ));
    }

    public function create(Branch $branch, Request $request): Response
    {
        /** @var \App\Models\Tenant\User $user */
        $user = $request->user();
        abort_unless(in_array($branch->id, $this->branchScope->allowedBranchIds($user), true), 403);

        $cashbook = $this->service->getOrCreateForBranch($branch);

        return Inertia::render('Tenant/Cashbook/Create', new CashbookCreateProps(
            branch: CashbookBranchData::fromModel($branch),
            currency: CashbookCurrencyData::fromModel($cashbook->currency),
            today: today()->toDateString(),
        ));
    }

    public function store(ManualReceiptStoreRequest $request, Branch $branch): RedirectResponse
    {
        /** @var \App\Models\Tenant\User $storeUser */
        $storeUser = $request->user();
        abort_unless(in_array($branch->id, $this->branchScope->allowedBranchIds($storeUser), true), 403);

        $cashbook = $this->service->getOrCreateForBranch($branch);

        $this->service->recordManualReceipt($cashbook, $request->toDto(), $storeUser);

        return redirect()
            ->route('cashbook.index', $branch)
            ->with('success', __('flash.cashbook.receipt_recorded'));
    }

    public function export(Branch $branch, Request $request): StreamedResponse
    {
        /** @var \App\Models\Tenant\User $user */
        $user = $request->user();
        abort_unless(in_array($branch->id, $this->branchScope->allowedBranchIds($user), true), 403);

        $cashbook = $this->service->getOrCreateForBranch($branch);

        /** @var array{type?: string, date_from?: string, date_to?: string, description?: string, amount_min?: string, amount_max?: string} $filters */
        $filters = $request->only(['type', 'date_from', 'date_to', 'description', 'amount_min', 'amount_max']);
        $entries = $this->repository->entriesForCashbook($cashbook, $filters);
        $symbol = $cashbook->currency->symbol;
        $filename = 'cashbook-' . str($branch->name)->slug() . '-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($entries, $symbol): void {
            $handle = fopen('php://output', 'w');
            assert($handle !== false);
            fputcsv($handle, ['Date', 'Description', 'Reference', 'Type', 'Amount (' . $symbol . ')', 'Notes']);
            foreach ($entries as $entry) {
                fputcsv($handle, CsvSanitizer::sanitizeRow([
                    $entry->entry_date->format('Y-m-d'),
                    $entry->description,
                    $entry->reference ?? '',
                    $entry->type,
                    number_format((float) $entry->amount, 2, '.', ''),
                    $entry->notes ?? '',
                ]));
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function destroy(Branch $branch, CashbookEntry $entry, Request $request): RedirectResponse
    {
        /** @var \App\Models\Tenant\User $user */
        $user = $request->user();
        abort_unless(in_array($branch->id, $this->branchScope->allowedBranchIds($user), true), 403);
        // The entry is bound by id alone, so it must really sit in the cashbook of the branch that was authorised.
        abort_unless($entry->cashbook->branch_id === $branch->id, 404);

        if ($entry->isAutoGenerated()) {
            return redirect()
                ->route('cashbook.index', $branch)
                ->with('error', __('flash.cashbook.auto_entry_delete_forbidden'));
        }

        $this->service->deleteManualReceipt($entry);

        return redirect()
            ->route('cashbook.index', $branch)
            ->with('success', __('flash.cashbook.receipt_deleted'));
    }
}
