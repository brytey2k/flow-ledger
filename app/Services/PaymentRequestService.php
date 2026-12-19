<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\Tenant\CreatePaymentRequestDto;
use App\DTOs\Tenant\DisbursePaymentRequestDto;
use App\DTOs\Tenant\PaymentRequestItemDto;
use App\Enums\Tenant\PaymentMethod;
use App\Enums\Tenant\PaymentRequestStatus;
use App\Enums\Tenant\PaymentRequestType;
use App\Exceptions\BranchCurrencyNotConfiguredException;
use App\Exceptions\StaffNotActiveException;
use App\Models\Tenant\Branch;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\Staff;
use App\Models\Tenant\User;
use App\Models\Tenant\WorkflowTemplate;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class PaymentRequestService
{
    public function __construct(
        private readonly WorkflowEngineService $engine,
        private readonly NotificationService $notifications,
        private readonly CashbookService $cashbook,
        private readonly LedgerPostingService $ledger,
        private readonly SettingsService $settingsService,
        private readonly WorkflowApproverResolver $approvers,
    ) {}

    /** @throws StaffNotActiveException when the requester is no longer an active staff member */
    public function createDraft(CreatePaymentRequestDto $dto, User|null $user = null): PaymentRequest
    {
        if (! Staff::query()->findOrFail($dto->staffId)->isActive()) {
            throw new StaffNotActiveException();
        }

        return DB::transaction(function () use ($dto, $user): PaymentRequest {
            $branch = Branch::findOrFail($dto->branchId);

            if ($branch->currency_id === null) {
                throw new BranchCurrencyNotConfiguredException('The branch has no currency configured.');
            }

            $totalAmount = Money::sum(array_map(fn(PaymentRequestItemDto $item): string => $item->amount, $dto->items));

            $request = PaymentRequest::create([
                'staff_id' => $dto->staffId,
                'branch_id' => $dto->branchId,
                'currency_id' => $branch->currency_id,
                'type' => $dto->type,
                'notes' => $dto->notes,
                'total_amount' => $totalAmount,
                'status' => PaymentRequestStatus::Draft->value,
                'ussd_session_id' => $dto->ussdSessionId,
            ]);

            $defaultAdvanceCostCodeId = $dto->type === PaymentRequestType::Advance->value
                ? $this->settingsService->getDefaultAdvanceCostCodeId()
                : null;

            foreach ($dto->items as $item) {
                $request->items()->create([
                    'description' => $item->description,
                    'amount' => $item->amount,
                    'cost_code_id' => $item->costCodeId ?? $defaultAdvanceCostCodeId,
                    'receipt_number' => $item->receiptNumber,
                ]);
            }

            activity()
                ->performedOn($request)
                ->causedBy($user)
                ->event('request.created')
                ->withProperties(['new_status' => 'draft'])
                ->log('Request created as draft');

            return $request;
        });
    }

    /** @throws StaffNotActiveException when the requester is no longer an active staff member */
    public function submit(PaymentRequest $request, User|null $user = null): void
    {
        if ($request->staff()->withTrashed()->first()?->isActive() === false) {
            throw new StaffNotActiveException();
        }

        DB::transaction(function () use ($request, $user): void {
            $template = WorkflowTemplate::resolveForBranch($request->type, $request->branch_id);

            $request->update([
                'status' => PaymentRequestStatus::InWorkflow->value,
                'submitted_at' => now(),
            ]);

            activity()
                ->performedOn($request)
                ->causedBy($user)
                ->event('request.submitted')
                ->withProperties(['old_status' => PaymentRequestStatus::Draft->value, 'new_status' => PaymentRequestStatus::InWorkflow->value])
                ->log('Submitted for approval');

            $this->engine->startWorkflow($request, $template, $user);
        });
    }

    public function disburse(PaymentRequest $request, DisbursePaymentRequestDto $dto, User|null $user = null): void
    {
        if ($user !== null && ! $this->approvers->canDisburse($request, $user)) {
            throw new AuthorizationException('A requester or approver cannot disburse the same request.');
        }

        DB::transaction(function () use ($request, $dto, $user): void {
            // The controller checked the status on a model read before this transaction. Take the row lock and
            // check again, so two simultaneous calls cannot both disburse and debit the cashbook twice.
            PaymentRequest::lockForUpdate()->findOrFail($request->id);
            $request->refresh();

            if ($request->status !== PaymentRequestStatus::Approved->value) {
                throw new \Symfony\Component\HttpKernel\Exception\ConflictHttpException('This request is no longer awaiting disbursement.');
            }

            $method = PaymentMethod::Cash;

            $request->update([
                'status' => PaymentRequestStatus::Disbursed->value,
                'disbursed_at' => now(),
                'disbursed_by_user_id' => $user?->id,
                'disbursement_method' => $method,
                'disbursement_reference' => $dto->reference,
            ]);

            $this->cashbook->recordDisbursement($request, $user);
            $this->ledger->recordDisbursement($request);

            activity()
                ->performedOn($request)
                ->causedBy($user)
                ->event('request.disbursed')
                ->withProperties(['old_status' => PaymentRequestStatus::Approved->value, 'new_status' => PaymentRequestStatus::Disbursed->value, 'method' => $method->value])
                ->log('Disbursed');
        });

        $this->notifications->notifyDisbursed($request);
    }

    public function updateDraft(PaymentRequest $paymentRequest, CreatePaymentRequestDto $dto, User|null $user = null): PaymentRequest
    {
        return DB::transaction(function () use ($paymentRequest, $dto, $user): PaymentRequest {
            $totalAmount = Money::sum(array_map(fn(PaymentRequestItemDto $item): string => $item->amount, $dto->items));

            $paymentRequest->update([
                'notes' => $dto->notes,
                'total_amount' => $totalAmount,
            ]);

            $paymentRequest->items()->delete();

            foreach ($dto->items as $item) {
                $paymentRequest->items()->create([
                    'description' => $item->description,
                    'amount' => $item->amount,
                    'cost_code_id' => $item->costCodeId,
                    'receipt_number' => $item->receiptNumber,
                ]);
            }

            activity()
                ->performedOn($paymentRequest)
                ->causedBy($user)
                ->event('request.updated')
                ->withProperties(['new_status' => PaymentRequestStatus::Draft->value])
                ->log('Request updated while in draft');

            return $paymentRequest->refresh();
        });
    }

    public function updateSentBack(PaymentRequest $paymentRequest, CreatePaymentRequestDto $dto, User|null $user = null): PaymentRequest
    {
        return DB::transaction(function () use ($paymentRequest, $dto, $user): PaymentRequest {
            $totalAmount = Money::sum(array_map(fn(PaymentRequestItemDto $item): string => $item->amount, $dto->items));

            $paymentRequest->update([
                'notes' => $dto->notes,
                'total_amount' => $totalAmount,
            ]);

            $paymentRequest->items()->delete();

            foreach ($dto->items as $item) {
                $paymentRequest->items()->create([
                    'description' => $item->description,
                    'amount' => $item->amount,
                    'cost_code_id' => $item->costCodeId,
                    'receipt_number' => $item->receiptNumber,
                ]);
            }

            activity()
                ->performedOn($paymentRequest)
                ->causedBy($user)
                ->event('request.updated')
                ->withProperties(['new_status' => PaymentRequestStatus::SentBack->value])
                ->log('Request updated while sent back');

            return $paymentRequest->refresh();
        });
    }

    public function cancel(PaymentRequest $request, User|null $user = null): void
    {
        DB::transaction(function () use ($request, $user): void {
            $request = PaymentRequest::lockForUpdate()->findOrFail($request->id);

            if (! $request->isCancelable()) {
                throw new \Symfony\Component\HttpKernel\Exception\ConflictHttpException('This request can no longer be cancelled.');
            }

            $oldStatus = $request->status;
            $activeInstance = $request->activeWorkflowInstance;

            if ($activeInstance instanceof \App\Models\Tenant\WorkflowInstance) {
                $activeInstance = \App\Models\Tenant\WorkflowInstance::lockForUpdate()->findOrFail($activeInstance->id);
                if ($activeInstance->hasDocumentHold()) {
                    throw new \Symfony\Component\HttpKernel\Exception\ConflictHttpException(
                        'Cancel the document window before cancelling this request.',
                    );
                }
                $activeStage = $activeInstance->instanceStages()
                    ->whereIn('status', ['active', 'blocked'])
                    ->first();

                // Pending stages are cancelled without a completion timestamp.
                $activeInstance->instanceStages()
                    ->whereIn('status', ['active', 'blocked'])
                    ->update(['status' => 'cancelled', 'completed_at' => now()]);

                $activeInstance->instanceStages()
                    ->where('status', 'pending')
                    ->update(['status' => 'cancelled']);

                $activeInstance->update([
                    'status' => 'cancelled',
                    'cancelled_at_stage_id' => $activeStage?->id,
                ]);
            }

            $request->update(['status' => PaymentRequestStatus::Cancelled->value]);

            activity()
                ->performedOn($request)
                ->causedBy($user)
                ->event('request.cancelled')
                ->withProperties(['old_status' => $oldStatus, 'new_status' => PaymentRequestStatus::Cancelled->value])
                ->log('Request cancelled');
        });
    }

    public function decline(PaymentRequest $request, User|null $user = null): void
    {
        DB::transaction(function () use ($request, $user): void {
            $request = PaymentRequest::lockForUpdate()->findOrFail($request->id);
            $oldStatus = $request->status;
            $activeInstance = $request->activeWorkflowInstance;

            if ($activeInstance instanceof \App\Models\Tenant\WorkflowInstance) {
                $activeInstance = \App\Models\Tenant\WorkflowInstance::lockForUpdate()->findOrFail($activeInstance->id);
                if ($activeInstance->hasDocumentHold()) {
                    throw new \Symfony\Component\HttpKernel\Exception\ConflictHttpException(
                        'This workflow is frozen while additional documents or advisory reviews are outstanding.',
                    );
                }
                // Pending stages are cancelled without a completion timestamp.
                $activeInstance->instanceStages()
                    ->whereIn('status', ['active', 'blocked'])
                    ->update(['status' => 'cancelled', 'completed_at' => now()]);

                $activeInstance->instanceStages()
                    ->where('status', 'pending')
                    ->update(['status' => 'cancelled']);

                $activeInstance->update(['status' => 'cancelled']);
            }

            $request->update(['status' => PaymentRequestStatus::Denied->value]);

            activity()
                ->performedOn($request)
                ->causedBy($user)
                ->event('request.denied')
                ->withProperties(['old_status' => $oldStatus, 'new_status' => PaymentRequestStatus::Denied->value])
                ->log('Request denied');
        });
    }
}
