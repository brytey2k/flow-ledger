<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Exceptions\InsufficientCashbookBalanceException;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\PaginationData;
use App\Http\Inertia\Data\Tenant\DisbursementCashPositionData;
use App\Http\Inertia\Data\Tenant\DisbursementFiltersData;
use App\Http\Inertia\Data\Tenant\DisbursementRequestData;
use App\Http\Inertia\Data\Tenant\DisbursementsIndexProps;
use App\Http\Requests\IndexFilterRequest;
use App\Http\Requests\Tenant\DisbursementStoreRequest;
use App\Models\Tenant\PaymentRequest;
use App\Repositories\BranchRepository;
use App\Repositories\PaymentRequestRepository;
use App\Services\BranchScopeService;
use App\Services\PaymentRequestService;
use App\Services\ReportService;
use App\Services\WorkflowApproverResolver;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class DisbursementsController extends Controller
{
    public function __construct(
        private readonly PaymentRequestService $service,
        private readonly PaymentRequestRepository $repository,
        private readonly BranchScopeService $branchScope,
        private readonly WorkflowApproverResolver $approvers,
        private readonly ReportService $reports,
        private readonly BranchRepository $branchRepository,
    ) {}

    public function index(IndexFilterRequest $request): Response
    {
        /** @var \App\Models\Tenant\User $user */
        $user = $request->user();
        $filters = $request->filters();
        $allowedBranchIds = $this->branchScope->allowedBranchIds($user);
        $requests = $this->repository->pendingDisbursement(
            $allowedBranchIds,
            user: $user,
            filters: $filters,
        );
        $branches = $this->branchRepository->allByIdsOrderedByName($allowedBranchIds);
        $cashPositions = $this->reports->cashPosition(
            $allowedBranchIds,
            now()->toDateString(),
            now()->toDateString(),
        )['cashbooks'];

        return Inertia::render('Tenant/Disbursements/Index', new DisbursementsIndexProps(
            requests: array_values(array_map(DisbursementRequestData::fromModel(...), $requests->items())),
            pagination: PaginationData::fromPaginator($requests),
            cashPositions: array_values($cashPositions->map(DisbursementCashPositionData::fromPosition(...))->all()),
            branches: array_values($branches->map(fn(string $name, int $id): OptionData => new OptionData(value: (string) $id, label: $name))->all()),
            filters: new DisbursementFiltersData(
                query: $filters['q'] ?? null,
                branchId: isset($filters['branch_id']) ? (int) $filters['branch_id'] : null,
            ),
        ));
    }

    public function store(DisbursementStoreRequest $request, PaymentRequest $paymentRequest): RedirectResponse
    {
        /** @var \App\Models\Tenant\User $user */
        $user = $request->user();

        abort_unless(in_array($paymentRequest->branch_id, $this->branchScope->allowedBranchIds($user), true), 403);

        if ($paymentRequest->status !== 'approved') {
            return redirect()->route('payment-requests.show', $paymentRequest)
                ->with('error', __('flash.requests.disburse_only_approved'));
        }

        abort_unless($this->approvers->canDisburse($paymentRequest, $user), 403);

        try {
            $this->service->disburse($paymentRequest, $request->toDto(), $user);
        } catch (InsufficientCashbookBalanceException) {
            return redirect()->route('payment-requests.show', $paymentRequest)
                ->with('error', __('flash.requests.insufficient_cashbook_balance'));
        }

        return redirect()->route('payment-requests.show', $paymentRequest)
            ->with('success', __('flash.requests.disbursed'));
    }
}
