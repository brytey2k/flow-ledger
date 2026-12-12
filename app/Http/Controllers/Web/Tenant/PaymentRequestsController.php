<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Enums\Tenant\PermissionKey;
use App\Exceptions\BranchCurrencyNotConfiguredException;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\PaginationData;
use App\Http\Inertia\Data\Tenant\DocumentRequestOwnerData;
use App\Http\Inertia\Data\Tenant\PaymentRequestAbilities;
use App\Http\Inertia\Data\Tenant\PaymentRequestCancellationData;
use App\Http\Inertia\Data\Tenant\PaymentRequestCreateProps;
use App\Http\Inertia\Data\Tenant\PaymentRequestDetailData;
use App\Http\Inertia\Data\Tenant\PaymentRequestEditProps;
use App\Http\Inertia\Data\Tenant\PaymentRequestFiltersData;
use App\Http\Inertia\Data\Tenant\PaymentRequestFormItemData;
use App\Http\Inertia\Data\Tenant\PaymentRequestItemData;
use App\Http\Inertia\Data\Tenant\PaymentRequestListItemData;
use App\Http\Inertia\Data\Tenant\PaymentRequestRequesterData;
use App\Http\Inertia\Data\Tenant\PaymentRequestRetirementData;
use App\Http\Inertia\Data\Tenant\PaymentRequestShowAbilities;
use App\Http\Inertia\Data\Tenant\PaymentRequestShowProps;
use App\Http\Inertia\Data\Tenant\PaymentRequestsIndexProps;
use App\Http\Inertia\Data\Tenant\PayrollDeductionData;
use App\Http\Inertia\Data\Tenant\PayrollDeductionOfferData;
use App\Http\Inertia\Data\Tenant\RequestAttachmentData;
use App\Http\Inertia\Data\Tenant\RequestTimelineEntryData;
use App\Http\Inertia\Data\Tenant\WorkflowStageAbilities;
use App\Http\Inertia\Data\Tenant\WorkflowStageSummaryData;
use App\Http\Requests\IndexFilterRequest;
use App\Http\Requests\Tenant\PaymentRequestStoreRequest;
use App\Http\Requests\Tenant\PaymentRequestUpdateRequest;
use App\Models\Tenant\Attachment;
use App\Models\Tenant\Comment;
use App\Models\Tenant\CostCode;
use App\Models\Tenant\Currency;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\PaymentRequestItem;
use App\Models\Tenant\PayrollDeductionRequest;
use App\Models\Tenant\RetirementRequest;
use App\Models\Tenant\Staff;
use App\Models\Tenant\User;
use App\Models\Tenant\WorkflowInstance;
use App\Models\Tenant\WorkflowInstanceStage;
use App\Repositories\BranchRepository;
use App\Repositories\CostCodeRepository;
use App\Repositories\PaymentRequestRepository;
use App\Services\BranchScopeService;
use App\Services\PaymentRequestService;
use App\Services\PayrollDeductionService;
use App\Services\SettingsService;
use App\Services\WorkflowApproverResolver;
use App\Services\WorkflowEngineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class PaymentRequestsController extends Controller
{
    public function __construct(
        private readonly PaymentRequestRepository $repository,
        private readonly PaymentRequestService $service,
        private readonly CostCodeRepository $costCodeRepository,
        private readonly WorkflowEngineService $workflowEngine,
        private readonly BranchScopeService $branchScope,
        private readonly SettingsService $settingsService,
        private readonly WorkflowApproverResolver $workflowApprovers,
        private readonly BranchRepository $branchRepository,
    ) {}

    public function index(IndexFilterRequest $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $request->filters();
        $allowedBranchIds = $this->branchScope->allowedBranchIds($user);
        $scope = ($filters['scope'] ?? null) === 'mine' ? 'mine' : 'branch';
        $status = $filters['status'] ?? null;
        $currentStaffId = $user->staffProfile?->id;
        $staffId = $scope === 'mine' ? $currentStaffId : null;

        $requests = $this->repository->paginated(
            $allowedBranchIds,
            status: $status,
            staffId: $staffId,
            search: $filters['q'] ?? null,
            branchId: $filters['branch_id'] ?? null,
        );
        $branches = $this->branchRepository->allByIdsOrderedByName($allowedBranchIds);
        $mayRetire = $user->can(PermissionKey::CreateRetirementRequest->value);

        return Inertia::render('Tenant/PaymentRequests/Index', new PaymentRequestsIndexProps(
            requests: array_values(collect($requests->items())->map(
                fn(PaymentRequest $paymentRequest): PaymentRequestListItemData => PaymentRequestListItemData::fromModel(
                    $paymentRequest,
                    canRetire: $mayRetire
                        && $currentStaffId !== null
                        && $currentStaffId === $paymentRequest->staff_id
                        && $paymentRequest->isAdvance()
                        && $paymentRequest->isDisbursed()
                        && $paymentRequest->retirementRequests->isEmpty(),
                ),
            )->all()),
            pagination: PaginationData::fromPaginator($requests),
            branches: array_values(collect($branches)->map(
                fn(mixed $name, int|string $id): OptionData => new OptionData(value: (string) $id, label: (string) $name),
            )->all()),
            filters: new PaymentRequestFiltersData(
                query: $filters['q'] ?? null,
                status: $status,
                scope: $scope,
                branchId: $filters['branch_id'] ?? null,
            ),
            can: PaymentRequestAbilities::for($user),
        ));
    }

    public function create(Request $request): RedirectResponse|Response
    {
        /** @var User $user */
        $user = $request->user();
        $staffProfile = $user->staffProfile()->with(['department', 'branch.currency'])->first();

        if (! $staffProfile instanceof Staff || $staffProfile->branch_id === null) {
            return redirect()->route('payment-requests.index')
                ->with('error', __('flash.requests.missing_staff_profile'));
        }

        if (! $staffProfile->isActive()) {
            return redirect()->route('payment-requests.index')
                ->with('error', __('flash.requests.staff_not_active'));
        }

        if ($staffProfile->branch?->currency_id === null) {
            return redirect()->route('payment-requests.index')
                ->with('error', __('flash.requests.branch_currency_not_configured'));
        }

        return Inertia::render('Tenant/PaymentRequests/Create', new PaymentRequestCreateProps(
            requester: PaymentRequestRequesterData::fromModel($staffProfile),
            currency: $this->currencyLabel($staffProfile->branch->currency),
            costCodes: $this->costCodeOptions(),
        ));
    }

    public function store(PaymentRequestStoreRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var Staff $staffProfile */
        $staffProfile = $user->staffProfile;

        try {
            $paymentRequest = $this->service->createDraft(
                $request->toDto($staffProfile->id, (int) $staffProfile->branch_id),
                $user,
            );
        } catch (BranchCurrencyNotConfiguredException) {
            return redirect()->route('payment-requests.index')
                ->with('error', __('flash.requests.branch_currency_not_configured'));
        }

        return redirect()->route('payment-requests.show', $paymentRequest)
            ->with('success', __('flash.requests.draft_saved'));
    }

    public function show(PaymentRequest $paymentRequest, Request $request, PayrollDeductionService $deductions): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(in_array($paymentRequest->branch_id, $this->branchScope->allowedBranchIds($user), true), 403);

        $paymentRequest = $this->repository->findWithDetails($paymentRequest->id);

        $activeInstanceStage = null;
        $canActOnActiveStage = false;
        $activeStageEligibility = [];

        /** @var WorkflowInstance|null $activeInstance */
        $activeInstance = $paymentRequest->activeWorkflowInstance;
        if ($activeInstance !== null) {
            foreach ($activeInstance->instanceStages->where('status', 'active') as $instanceStage) {
                $canCurrentUserAct = $this->workflowEngine->canUserActOnStage($instanceStage, $user);
                $activeStageEligibility[$instanceStage->id] = [
                    'eligible_count' => $this->workflowApprovers->eligibleUserCount($instanceStage),
                    'can_current_user_act' => $canCurrentUserAct,
                ];

                if ($canCurrentUserAct && $activeInstanceStage === null) {
                    $activeInstanceStage = $instanceStage;
                }
            }

            $canActOnActiveStage = $activeInstanceStage !== null;
        }

        $isOwner = $user->staffProfile?->id === $paymentRequest->staff_id;
        $canDisburse = $this->workflowApprovers->canDisburse($paymentRequest, $user);
        $requireSourceDocuments = $this->settingsService->isExpenseSourceDocumentRequired();
        $documentRequest = $paymentRequest->activeWorkflowInstance?->unresolvedDocumentRequests->first();
        $isEditable = $paymentRequest->isDraft() || $paymentRequest->isSentBack();
        /** @var PayrollDeductionRequest|null $latestDeduction */
        $latestDeduction = $paymentRequest->isAdvance()
            ? $paymentRequest->payrollDeductionRequests()->with('requestedBy')->latest('id')->first()
            : null;
        $retirementDueOn = $deductions->retirementDueOn($paymentRequest);
        $deductionOffer = $retirementDueOn !== null && $user->can(PermissionKey::RequestPayrollDeduction->value) && $deductions->refusal($paymentRequest) === null
            ? new PayrollDeductionOfferData(
                amount: $deductions->remainingAmount($paymentRequest),
                reason: __('eazi_hr.deductions.default_reason'),
                retirementDueOn: $retirementDueOn->toDateString(),
            )
            : null;

        return Inertia::render('Tenant/PaymentRequests/Show', new PaymentRequestShowProps(
            request: $this->detail($paymentRequest),
            items: array_values($paymentRequest->items->map(
                fn(PaymentRequestItem $item): PaymentRequestItemData => PaymentRequestItemData::fromModel($item),
            )->all()),
            retirements: array_values($paymentRequest->retirementRequests->sortByDesc('created_at')->map(
                fn(RetirementRequest $retirement): PaymentRequestRetirementData => PaymentRequestRetirementData::fromModel($retirement),
            )->all()),
            attachments: array_values($paymentRequest->attachments->map(
                fn(Attachment $attachment): RequestAttachmentData => RequestAttachmentData::fromModel(
                    $attachment,
                    canDelete: $isOwner && $attachment->workflow_document_request_id === null && $isEditable,
                ),
            )->all()),
            documentRequest: DocumentRequestOwnerData::forViewer($documentRequest, $user),
            timeline: $this->timeline($paymentRequest, $user),
            stages: $activeInstance === null ? [] : array_values($activeInstance->instanceStages
                ->sortBy('stage.display_order')
                ->map(fn(WorkflowInstanceStage $instanceStage): WorkflowStageSummaryData => WorkflowStageSummaryData::fromModel(
                    $instanceStage,
                    $activeStageEligibility[$instanceStage->id] ?? null,
                ))
                ->all()),
            activeRetirementId: $paymentRequest->isAdvance() && $paymentRequest->isDisbursed() ? $paymentRequest->activeRetirement()?->id : null,
            payrollDeduction: $latestDeduction !== null ? PayrollDeductionData::fromModel($latestDeduction) : null,
            payrollDeductionOffer: $deductionOffer,
            can: new PaymentRequestShowAbilities(
                isOwner: $isOwner,
                deleteDraft: $user->can(PermissionKey::DeletePaymentRequest->value),
                reviewStageId: $activeInstanceStage?->id,
                disburseRequests: $user->can(PermissionKey::DisburseRequests->value),
                disburse: $canDisburse,
                createRetirement: $user->can(PermissionKey::CreateRetirementRequest->value),
                hasOpenDocumentRequest: $documentRequest !== null,
                sourceDocumentsRequired: $requireSourceDocuments && $paymentRequest->attachments->isEmpty() && $isEditable,
                workflowStages: WorkflowStageAbilities::for($user),
            ),
        ));
    }

    public function edit(PaymentRequest $paymentRequest, Request $request): RedirectResponse|Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(in_array($paymentRequest->branch_id, $this->branchScope->allowedBranchIds($user), true), 403);

        if (! in_array($paymentRequest->status, ['draft', 'sent_back'], true)) {
            return redirect()->route('payment-requests.show', $paymentRequest)
                ->with('error', __('flash.requests.edit_only_sent_back'));
        }

        if ($user->staffProfile?->id !== $paymentRequest->staff_id) {
            return redirect()->route('payment-requests.show', $paymentRequest)
                ->with('error', __('flash.requests.edit_not_owner'));
        }

        if (! $user->staffProfile->isActive()) {
            return redirect()->route('payment-requests.show', $paymentRequest)
                ->with('error', __('flash.requests.staff_not_active_change'));
        }

        $paymentRequest->load('items.costCode', 'currency', 'staff.department', 'staff.branch');

        /** @var Staff $staff */
        $staff = $paymentRequest->staff;

        return Inertia::render('Tenant/PaymentRequests/Edit', new PaymentRequestEditProps(
            id: $paymentRequest->id,
            type: $paymentRequest->type,
            notes: $paymentRequest->notes,
            items: array_values($paymentRequest->items->map(
                fn(PaymentRequestItem $item): PaymentRequestFormItemData => PaymentRequestFormItemData::fromModel($item),
            )->all()),
            requester: PaymentRequestRequesterData::fromModel($staff),
            currency: $this->currencyLabel($paymentRequest->currency),
            costCodes: $this->costCodeOptions(),
        ));
    }

    public function update(PaymentRequestUpdateRequest $request, PaymentRequest $paymentRequest): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(in_array($paymentRequest->branch_id, $this->branchScope->allowedBranchIds($user), true), 403);

        if (! in_array($paymentRequest->status, ['draft', 'sent_back'], true)) {
            return redirect()->route('payment-requests.show', $paymentRequest)
                ->with('error', __('flash.requests.edit_only_sent_back'));
        }

        if ($user->staffProfile?->id !== $paymentRequest->staff_id) {
            return redirect()->route('payment-requests.show', $paymentRequest)
                ->with('error', __('flash.requests.edit_not_owner'));
        }

        if (! $user->staffProfile->isActive()) {
            return redirect()->route('payment-requests.show', $paymentRequest)
                ->with('error', __('flash.requests.staff_not_active_change'));
        }

        /** @var Staff $staffProfile */
        $staffProfile = $user->staffProfile;

        $dto = $request->toDto($staffProfile->id, (int) $staffProfile->branch_id, $paymentRequest->type);

        if ($paymentRequest->isDraft()) {
            $this->service->updateDraft($paymentRequest, $dto, $user);
        } else {
            $this->service->updateSentBack($paymentRequest, $dto, $user);
        }

        return redirect()->route('payment-requests.show', $paymentRequest)
            ->with('success', __('flash.requests.updated'));
    }

    public function destroy(PaymentRequest $paymentRequest, Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(in_array($paymentRequest->branch_id, $this->branchScope->allowedBranchIds($user), true), 403);

        if (! $paymentRequest->isDraft()) {
            return redirect()->route('payment-requests.show', $paymentRequest)
                ->with('error', __('flash.requests.draft_delete_only'));
        }

        $paymentRequest->delete();

        return redirect()->route('payment-requests.index')
            ->with('success', __('flash.requests.deleted'));
    }

    /**
     * The request's details as its page shows them.
     *
     * @param PaymentRequest $paymentRequest
     */
    private function detail(PaymentRequest $paymentRequest): PaymentRequestDetailData
    {
        $cancellation = null;

        if ($paymentRequest->status === 'cancelled') {
            /** @var Activity|null $cancelLog */
            $cancelLog = $paymentRequest->activities->firstWhere('event', 'request.cancelled');
            /** @var WorkflowInstance|null $cancelledInstance */
            $cancelledInstance = $paymentRequest->workflowInstances()
                ->with('cancelledAtStage.stage')
                ->where('status', 'cancelled')
                ->latest()
                ->first();

            if ($cancelLog !== null || $cancelledInstance !== null) {
                $cancellation = new PaymentRequestCancellationData(
                    cancelledAt: $cancelLog?->created_at?->toImmutable(),
                    stageName: $cancelledInstance?->cancelledAtStage?->stage?->name,
                );
            }
        }

        /** @var Currency|null $currency */
        $currency = $paymentRequest->currency;

        return new PaymentRequestDetailData(
            id: $paymentRequest->id,
            type: $paymentRequest->type,
            status: $paymentRequest->status,
            workflowVersion: $paymentRequest->activeWorkflowInstance?->template?->version,
            createdAt: $paymentRequest->created_at?->toImmutable(),
            staffName: $paymentRequest->staff?->full_name,
            branchName: $paymentRequest->branch?->name,
            currencyLabel: $currency === null ? null : ($currency->short_name ?? '—') . ' — ' . $currency->name,
            currencySymbol: $currency?->symbol,
            totalAmount: number_format((float) $paymentRequest->total_amount, 2),
            submittedAt: $paymentRequest->submitted_at?->toImmutable(),
            approvedAt: $paymentRequest->approved_at?->toImmutable(),
            cancellation: $cancellation,
            notes: $paymentRequest->notes,
            disbursedAt: $paymentRequest->disbursed_at?->toImmutable(),
            disbursementMethod: $paymentRequest->disbursement_method?->value,
            disbursementReference: $paymentRequest->disbursement_reference,
        );
    }

    /**
     * The request's activities and comments, newest first.
     *
     * @param PaymentRequest $paymentRequest
     * @param User $viewer
     *
     * @return list<RequestTimelineEntryData>
     */
    private function timeline(PaymentRequest $paymentRequest, User $viewer): array
    {
        /** @var Collection<int, RequestTimelineEntryData> $activities */
        $activities = $paymentRequest->activities->sortByDesc('created_at')->map(
            fn(Activity $activity): RequestTimelineEntryData => RequestTimelineEntryData::fromActivity($activity),
        )->toBase();
        $comments = $paymentRequest->comments->map(
            fn(Comment $comment): RequestTimelineEntryData => RequestTimelineEntryData::fromComment($comment, $viewer->id),
        )->toBase();

        return array_values($activities->merge($comments)->sortByDesc(
            fn(RequestTimelineEntryData $entry): string => $entry->at?->format('Y-m-d H:i:s.u') ?? '',
        )->all());
    }

    /**
     * A currency as the request form and page name it: "GHS — Ghana Cedi".
     *
     * @param Currency|null $currency
     */
    private function currencyLabel(Currency|null $currency): string
    {
        return $currency === null ? '—' : $currency->short_name . ' — ' . $currency->name;
    }

    /**
     * Every cost code, by code, for the line items' cost code selects.
     *
     * @return list<OptionData>
     */
    private function costCodeOptions(): array
    {
        return array_values($this->costCodeRepository->allOrderedByCode()->map(
            fn(CostCode $costCode): OptionData => new OptionData(value: (string) $costCode->id, label: $costCode->code . ' — ' . $costCode->name),
        )->all());
    }
}
