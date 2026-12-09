<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Enums\Tenant\PermissionKey;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\PaginationData;
use App\Http\Inertia\Data\Tenant\DocumentRequestOwnerData;
use App\Http\Inertia\Data\Tenant\RequestAttachmentData;
use App\Http\Inertia\Data\Tenant\RequestTimelineEntryData;
use App\Http\Inertia\Data\Tenant\RetirementAdvanceData;
use App\Http\Inertia\Data\Tenant\RetirementDetailData;
use App\Http\Inertia\Data\Tenant\RetirementFiltersData;
use App\Http\Inertia\Data\Tenant\RetirementFormItemData;
use App\Http\Inertia\Data\Tenant\RetirementLineItemData;
use App\Http\Inertia\Data\Tenant\RetirementListItemData;
use App\Http\Inertia\Data\Tenant\RetirementRequestCreateProps;
use App\Http\Inertia\Data\Tenant\RetirementRequestEditProps;
use App\Http\Inertia\Data\Tenant\RetirementRequestShowProps;
use App\Http\Inertia\Data\Tenant\RetirementRequestsIndexProps;
use App\Http\Inertia\Data\Tenant\RetirementShowAbilities;
use App\Http\Inertia\Data\Tenant\WorkflowStageAbilities;
use App\Http\Inertia\Data\Tenant\WorkflowStageSummaryData;
use App\Http\Requests\IndexFilterRequest;
use App\Http\Requests\Tenant\RetirementRequestStoreRequest;
use App\Http\Requests\Tenant\RetirementRequestUpdateRequest;
use App\Models\Tenant\Activity;
use App\Models\Tenant\Attachment;
use App\Models\Tenant\Comment;
use App\Models\Tenant\CostCode;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\RetirementRequest;
use App\Models\Tenant\RetirementRequestItem;
use App\Models\Tenant\User;
use App\Models\Tenant\WorkflowInstanceStage;
use App\Repositories\CostCodeRepository;
use App\Repositories\RetirementRequestRepository;
use App\Services\BranchScopeService;
use App\Services\RetirementService;
use App\Services\WorkflowApproverResolver;
use App\Services\WorkflowEngineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class RetirementRequestsController extends Controller
{
    public function __construct(
        private readonly RetirementRequestRepository $repository,
        private readonly RetirementService $service,
        private readonly CostCodeRepository $costCodeRepository,
        private readonly WorkflowEngineService $workflowEngine,
        private readonly WorkflowApproverResolver $workflowApprovers,
        private readonly BranchScopeService $branchScope,
    ) {}

    public function index(IndexFilterRequest $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $request->filters();
        $retirements = $this->repository->paginated($this->branchScope->allowedBranchIds($user), filters: $filters);

        return Inertia::render('Tenant/RetirementRequests/Index', new RetirementRequestsIndexProps(
            retirements: array_values(array_map(RetirementListItemData::fromModel(...), $retirements->items())),
            pagination: PaginationData::fromPaginator($retirements),
            filters: new RetirementFiltersData(
                query: $filters['q'] ?? null,
                status: $filters['status'] ?? null,
            ),
        ));
    }

    public function create(PaymentRequest $paymentRequest, Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(in_array($paymentRequest->branch_id, $this->branchScope->allowedBranchIds($user), true), 403);
        abort_unless($user->staffProfile?->id === $paymentRequest->staff_id, 403, 'You do not own this advance request.');
        abort_unless($paymentRequest->isAdvance(), 422, 'Only advance requests can be retired.');
        abort_unless($paymentRequest->status === 'disbursed', 422, 'Can only retire disbursed advances.');
        // Disallow creating a new retirement if there is an active (non-cancelled) retirement
        abort_if($paymentRequest->hasPendingRetirement(), 422, 'This advance already has a retirement in progress.');

        $paymentRequest->load('staff', 'branch', 'currency', 'items.costCode');

        return Inertia::render('Tenant/RetirementRequests/Create', new RetirementRequestCreateProps(
            advance: RetirementAdvanceData::fromModel($paymentRequest),
            advanceItems: array_values($paymentRequest->items->map(RetirementLineItemData::fromModel(...))->all()),
            costCodes: $this->costCodeOptions(),
        ));
    }

    public function store(RetirementRequestStoreRequest $request, PaymentRequest $paymentRequest): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(in_array($paymentRequest->branch_id, $this->branchScope->allowedBranchIds($user), true), 403);
        abort_unless($user->staffProfile?->id === $paymentRequest->staff_id, 403, 'You do not own this advance request.');
        abort_unless($paymentRequest->isAdvance(), 422, 'Only advance requests can be retired.');
        abort_unless($paymentRequest->status === 'disbursed', 422, 'Can only retire disbursed advances.');
        // Disallow creating a new retirement if there is an active (non-cancelled) retirement
        abort_if($paymentRequest->hasPendingRetirement(), 422, 'This advance already has a retirement in progress.');

        /** @var User $user */
        $user = $request->user();
        $retirement = $this->service->createDraft($paymentRequest, $request->toDto(), $user);

        return redirect()->route('retirement-requests.show', $retirement)
            ->with('success', __('flash.retirements.draft_saved'));
    }

    public function show(RetirementRequest $retirementRequest, Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(in_array($retirementRequest->paymentRequest?->branch_id, $this->branchScope->allowedBranchIds($user), true), 403);

        $retirementRequest = $this->repository->findWithDetails($retirementRequest->id);

        $isOwner = $user->staffProfile?->id === $retirementRequest->paymentRequest?->staff_id;

        $activeInstanceStage = null;
        $canActOnActiveStage = false;
        $activeStageEligibility = [];

        /** @var \App\Models\Tenant\WorkflowInstance|null $activeInstance */
        $activeInstance = $retirementRequest->activeWorkflowInstance;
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

        $documentRequest = $retirementRequest->activeWorkflowInstance?->unresolvedDocumentRequests->first();
        $isEditable = $retirementRequest->isDraft() || $retirementRequest->isSentBack();

        return Inertia::render('Tenant/RetirementRequests/Show', new RetirementRequestShowProps(
            retirement: RetirementDetailData::fromModel($retirementRequest),
            items: array_values($retirementRequest->items->map(
                fn(RetirementRequestItem $item): RetirementLineItemData => RetirementLineItemData::fromModel($item),
            )->all()),
            attachments: array_values($retirementRequest->attachments->map(
                fn(Attachment $attachment): RequestAttachmentData => RequestAttachmentData::fromModel(
                    $attachment,
                    canDelete: $isOwner && $isEditable && $attachment->workflow_document_request_id === null && $attachment->user_id === $user->id,
                ),
            )->all()),
            documentRequest: DocumentRequestOwnerData::forViewer($documentRequest, $user),
            timeline: $this->timeline($retirementRequest, $user),
            stages: $activeInstance === null ? null : array_values($activeInstance->instanceStages
                ->sortBy('stage.display_order')
                ->map(fn(WorkflowInstanceStage $instanceStage): WorkflowStageSummaryData => WorkflowStageSummaryData::fromModel(
                    $instanceStage,
                    $activeStageEligibility[$instanceStage->id] ?? null,
                ))
                ->all()),
            can: new RetirementShowAbilities(
                isOwner: $isOwner,
                reviewStageId: $activeInstanceStage?->id,
                uploadAttachments: $isOwner && $isEditable && $user->can(PermissionKey::CreateRetirementRequest->value),
                settle: $user->can(PermissionKey::SettleRetirements->value),
                hasOpenDocumentRequest: $documentRequest !== null,
                workflowStages: WorkflowStageAbilities::for($user),
            ),
        ));
    }

    public function edit(RetirementRequest $retirementRequest, Request $request): RedirectResponse|Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(in_array($retirementRequest->paymentRequest?->branch_id, $this->branchScope->allowedBranchIds($user), true), 403);

        $retirementRequest->load('paymentRequest.currency', 'paymentRequest.staff.department', 'paymentRequest.branch', 'items.costCode');

        if (! $retirementRequest->isDraft() && ! $retirementRequest->isSentBack()) {
            return redirect()->route('retirement-requests.show', $retirementRequest)
                ->with('error', __('flash.retirements.edit_only_sent_back'));
        }

        if ($user->staffProfile?->id !== $retirementRequest->paymentRequest?->staff_id) {
            return redirect()->route('retirement-requests.show', $retirementRequest)
                ->with('error', __('flash.retirements.edit_not_owner'));
        }

        /** @var PaymentRequest $paymentRequest */
        $paymentRequest = $retirementRequest->paymentRequest;

        return Inertia::render('Tenant/RetirementRequests/Edit', new RetirementRequestEditProps(
            retirementId: $retirementRequest->id,
            notes: $retirementRequest->notes,
            noMoneySpent: $retirementRequest->no_money_spent,
            items: array_values($retirementRequest->items->map(RetirementFormItemData::fromModel(...))->all()),
            advance: RetirementAdvanceData::fromModel($paymentRequest),
            costCodes: $this->costCodeOptions(),
        ));
    }

    public function update(RetirementRequestUpdateRequest $request, RetirementRequest $retirementRequest): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(in_array($retirementRequest->paymentRequest?->branch_id, $this->branchScope->allowedBranchIds($user), true), 403);

        if (! $retirementRequest->isDraft() && ! $retirementRequest->isSentBack()) {
            return redirect()->route('retirement-requests.show', $retirementRequest)
                ->with('error', __('flash.retirements.edit_only_sent_back'));
        }

        if ($user->staffProfile?->id !== $retirementRequest->paymentRequest->staff_id) {
            return redirect()->route('retirement-requests.show', $retirementRequest)
                ->with('error', __('flash.retirements.edit_not_owner'));
        }

        if ($retirementRequest->isDraft()) {
            $this->service->updateDraft($retirementRequest, $request->toDto(), $user);
        } else {
            $this->service->updateSentBack($retirementRequest, $request->toDto(), $user);
        }

        return redirect()->route('retirement-requests.show', $retirementRequest)
            ->with('success', __('flash.retirements.updated'));
    }

    /**
     * The retirement's activities and comments, newest first.
     *
     * @param RetirementRequest $retirementRequest
     * @param User $viewer
     *
     * @return list<RequestTimelineEntryData>
     */
    private function timeline(RetirementRequest $retirementRequest, User $viewer): array
    {
        /** @var Collection<int, RequestTimelineEntryData> $activities */
        $activities = new Collection();
        foreach ($retirementRequest->activities->sortByDesc('created_at') as $activity) {
            if ($activity instanceof Activity) {
                $activities->push(RequestTimelineEntryData::fromActivity($activity));
            }
        }
        $comments = $retirementRequest->comments->map(
            fn(Comment $comment): RequestTimelineEntryData => RequestTimelineEntryData::fromComment($comment, $viewer->id),
        )->toBase();

        return array_values($activities->merge($comments)->sortByDesc(
            fn(RequestTimelineEntryData $entry): string => $entry->at?->format('Y-m-d H:i:s.u') ?? '',
        )->all());
    }

    /**
     * Every cost code, by code, as the expenditure rows' select lists them.
     *
     * @return list<OptionData>
     */
    private function costCodeOptions(): array
    {
        return array_values($this->costCodeRepository->allOrderedByCode()
            ->map(fn(CostCode $code): OptionData => new OptionData(value: (string) $code->id, label: $code->code . ' — ' . $code->name))
            ->all());
    }
}
