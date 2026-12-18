<?php

declare(strict_types=1);

namespace App\Services\Ussd;

use App\DTOs\Tenant\CreatePaymentRequestDto;
use App\DTOs\Tenant\PaymentRequestItemDto;
use App\Enums\Tenant\PaymentRequestType;
use App\Enums\Tenant\PermissionKey;
use App\Enums\UssdAdvanceProblem;
use App\Models\Tenant;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\User;
use App\Models\Tenant\WorkflowTemplate;
use App\Services\BillingEntitlementService;
use App\Services\BranchScopeService;
use App\Services\PaymentRequestService;
use App\Services\SettingsService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Requests an advance the way the web does, in one go instead of a draft first. Runs inside the caller's tenant.
 */
class UssdAdvanceService
{
    public function __construct(
        private readonly PaymentRequestService $requests,
        private readonly BranchScopeService $branchScope,
        private readonly SettingsService $settings,
        private readonly BillingEntitlementService $billing,
    ) {}

    /** @return numeric-string|null the most one advance may be for, or null for no maximum */
    public function maximumAmount(): string|null
    {
        return $this->settings->getUssdMaximumAmount();
    }

    /** @param numeric-string $amount */
    public function isTooMuch(string $amount): bool
    {
        $maximum = $this->maximumAmount();

        return $maximum !== null && bccomp($amount, $maximum, 2) === 1;
    }

    /** What stops this person from requesting an advance, checked as the web checks it, or null if nothing does. */
    public function problem(User $user): UssdAdvanceProblem|null
    {
        $branch = $user->staffProfile?->branch;
        $tenant = tenant();

        return match (true) {
            $tenant instanceof Tenant && $this->billing->isReadOnly($tenant) => UssdAdvanceProblem::OnHold,
            ! $user->can(PermissionKey::CreatePaymentRequest->value) => UssdAdvanceProblem::NoPermission,
            $branch === null, ! in_array($branch->id, $this->branchScope->allowedBranchIds($user), true) => UssdAdvanceProblem::NoBranch,
            $branch->currency_id === null => UssdAdvanceProblem::NoCurrency,
            WorkflowTemplate::setupProblem(PaymentRequestType::Advance->value, $branch->id) !== null => UssdAdvanceProblem::NoWorkflow,
            default => null,
        };
    }

    /**
     * Creates and submits the advance, or leaves nothing behind. A session that already made one gets it back.
     *
     * @param User $user someone `problem()` found nothing wrong with
     * @param numeric-string $amount a two-place decimal string
     * @param string $purpose
     * @param string $sessionId
     */
    public function request(User $user, string $amount, string $purpose, string $sessionId): PaymentRequest
    {
        $staff = $user->staffProfile()->firstOrFail();

        try {
            return DB::transaction(function () use ($user, $staff, $amount, $purpose, $sessionId): PaymentRequest {
                $request = $this->requests->createDraft(new CreatePaymentRequestDto(
                    staffId: $staff->id,
                    branchId: (int) $staff->branch_id,
                    type: PaymentRequestType::Advance->value,
                    notes: null,
                    items: [new PaymentRequestItemDto($purpose, $amount, costCodeId: null, receiptNumber: null)],
                    ussdSessionId: $sessionId,
                ), $user);

                $this->requests->submit($request, $user);

                return $request;
            });
        } catch (UniqueConstraintViolationException) {
            return PaymentRequest::withTrashed()->where('staff_id', $staff->id)->where('ussd_session_id', $sessionId)->firstOrFail();
        }
    }
}
