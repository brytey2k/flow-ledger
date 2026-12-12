<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Tenant\PayrollDeductionStatus;
use App\Jobs\SendPayrollDeductionRequest;
use App\Models\Tenant\Currency;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\PayrollDeductionRequest;
use App\Models\Tenant\Staff;
use App\Models\Tenant\User;
use App\Support\Money;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Recovering an unretired advance through eazi-hr's payroll (docs/integrations/eazi-hr.md, section 6). A request is
 * recorded here and sent by a queued job, then its status is read back from eazi-hr until it is rejected or
 * recovered. The money recovered is not recorded in the cashbook or the ledger.
 */
class PayrollDeductionService
{
    private const string PATH = '/api/v1/integrations/flow-ledger/deduction-requests';

    public function __construct(
        private readonly EaziHrIntegrationService $integration,
        private readonly EaziHrClient $client,
        private readonly SettingsService $settings,
    ) {}

    /**
     * When an advance's retirement falls due: the day it was disbursed plus the retirement reminders' grace period,
     * the same rule the overdue reminders use. Null for anything but a disbursed advance.
     *
     * @param PaymentRequest $paymentRequest
     */
    public function retirementDueOn(PaymentRequest $paymentRequest): Carbon|null
    {
        if (! $paymentRequest->isAdvance() || ! $paymentRequest->isDisbursed() || $paymentRequest->disbursed_at === null) {
            return null;
        }

        return Carbon::parse($paymentRequest->disbursed_at)->startOfDay()->addDays($this->settings->getRetirementReminderSettings()['grace_period_days']);
    }

    /** Whether an advance is still unretired on or after its retirement due day, with no retirement under way. */
    public function isOverdue(PaymentRequest $paymentRequest): bool
    {
        $dueOn = $this->retirementDueOn($paymentRequest);

        return $dueOn !== null && ! Carbon::today()->lt($dueOn) && ! $paymentRequest->hasPendingRetirement();
    }

    /** The request still open for an advance, if any. */
    public function openRequestFor(PaymentRequest $paymentRequest): PayrollDeductionRequest|null
    {
        /** @var PayrollDeductionRequest|null $open */
        $open = $paymentRequest->payrollDeductionRequests()->whereIn('status', PayrollDeductionStatus::open())->latest('id')->first();

        return $open;
    }

    /**
     * What earlier payroll requests have already recovered from an advance, "300.00", whatever their status.
     *
     * @param PaymentRequest $paymentRequest
     *
     * @return numeric-string
     */
    public function alreadyRecovered(PaymentRequest $paymentRequest): string
    {
        $recovered = '0.00';
        foreach ($paymentRequest->payrollDeductionRequests()->pluck('recovered_amount') as $amount) {
            $recovered = bcadd($recovered, Money::of($amount ?? '0'), 2);
        }

        return $recovered;
    }

    /**
     * The most a new payroll request may recover from an advance: its amount less what earlier requests recovered.
     * A settled retirement takes the advance out of payroll recovery altogether, so it is not subtracted here.
     *
     * @param PaymentRequest $paymentRequest
     *
     * @return numeric-string
     */
    public function remainingAmount(PaymentRequest $paymentRequest): string
    {
        $remaining = bcsub(Money::of($paymentRequest->getAttribute('total_amount')), $this->alreadyRecovered($paymentRequest), 2);

        return bccomp($remaining, '0', 2) > 0 ? $remaining : '0.00';
    }

    /**
     * Why an advance cannot be sent to payroll, as a translation key; null when it can. The user's permission is
     * checked by the route.
     *
     * @param PaymentRequest $paymentRequest
     */
    public function refusal(PaymentRequest $paymentRequest): string|null
    {
        /** @var Staff|null $staff */
        $staff = $paymentRequest->staff()->withTrashed()->first();

        return match (true) {
            ! $this->integration->isActive() => 'eazi_hr.deductions.refusals.integration_off',
            ! $this->isOverdue($paymentRequest) => 'eazi_hr.deductions.refusals.not_overdue',
            $staff === null || ! $staff->isLinkedToEaziHr() => 'eazi_hr.deductions.refusals.not_linked',
            $this->openRequestFor($paymentRequest) !== null => 'eazi_hr.deductions.refusals.already_open',
            $paymentRequest->payrollDeductionRequests()->where('status', PayrollDeductionStatus::Recovered)->exists() => 'eazi_hr.deductions.refusals.already_recovered',
            bccomp($this->remainingAmount($paymentRequest), '0', 2) <= 0 => 'eazi_hr.deductions.refusals.nothing_left',
            default => null,
        };
    }

    /**
     * Records a request to recover an overdue advance through payroll and queues it to be sent.
     *
     * @param PaymentRequest $paymentRequest
     * @param User $user
     * @param numeric-string $amount
     * @param int $installments
     * @param string $reason
     *
     * @throws ValidationException when the advance cannot be sent to payroll
     */
    public function request(PaymentRequest $paymentRequest, User $user, string $amount, int $installments, string $reason): PayrollDeductionRequest
    {
        $deduction = DB::transaction(function () use ($paymentRequest, $user, $amount, $installments, $reason): PayrollDeductionRequest {
            /** @var PaymentRequest $locked */
            $locked = PaymentRequest::query()->whereKey($paymentRequest->getKey())->lockForUpdate()->firstOrFail();

            $refusal = $this->refusal($locked);
            if ($refusal !== null) {
                throw ValidationException::withMessages(['payroll_deduction' => __($refusal)]);
            }
            $remaining = $this->remainingAmount($locked);
            if (bccomp(Money::of($amount), $remaining, 2) > 0) {
                throw ValidationException::withMessages(['amount' => __('eazi_hr.deductions.amount_too_large', ['amount' => $remaining])]);
            }

            /** @var Currency|null $currency */
            $currency = $locked->currency()->first();

            $deduction = PayrollDeductionRequest::create([
                'staff_id' => $locked->staff_id,
                'payment_request_id' => $locked->id,
                'amount' => Money::of($amount),
                'currency' => $currency !== null ? $currency->short_name : '',
                'installments' => $installments,
                'reason' => $reason,
                'reference' => sprintf('PR-%05d', $locked->id),
                'requested_by_user_id' => $user->id,
                'status' => PayrollDeductionStatus::Queued,
            ]);

            activity()
                ->performedOn($locked)
                ->causedBy($user)
                ->event('payroll_deduction.requested')
                ->withProperties([
                    'external_id' => $deduction->external_id,
                    'amount' => $deduction->amount,
                    'installments' => $installments,
                    'reason' => $reason,
                ])
                ->log('Recovery through payroll requested');

            return $deduction;
        });

        $this->dispatch($deduction);

        return $deduction;
    }

    /** Queues a recorded request to be sent to eazi-hr. */
    public function dispatch(PayrollDeductionRequest $deduction): void
    {
        $tenantId = tenant('id');
        if (! is_string($tenantId)) {
            return;
        }

        try {
            $pending = SendPayrollDeductionRequest::dispatch($tenantId, $deduction->id)
                ->onConnection(config()->string('eazi-hr.queue_connection'))
                ->onQueue(config()->string('eazi-hr.queue'))
                ->afterCommit();
            // A pending dispatch is sent when it is destroyed: do it here, inside the try.
            unset($pending);
        } catch (Throwable $exception) {
            // On a sync queue the send runs here; a failed one stays queued for the scheduled resend.
            report($exception);
        }
    }

    /**
     * Sends a queued request to eazi-hr. A request eazi-hr refuses to take is marked failed; one that could not be
     * delivered (eazi-hr or IAM unreachable, or eazi-hr failing) throws, for the job to try again later.
     *
     * @param int $deductionId
     *
     * @throws RuntimeException when the request could not be delivered and should be tried again
     */
    public function send(int $deductionId): void
    {
        /** @var PayrollDeductionRequest|null $deduction */
        $deduction = PayrollDeductionRequest::query()->with(['staff', 'requestedBy'])->find($deductionId);
        if ($deduction === null || $deduction->status !== PayrollDeductionStatus::Queued) {
            return;
        }

        $destination = $this->integration->destination();
        if ($destination === null) {
            $this->recordError($deduction, 'The eazi-hr integration is off or its address is not set.');

            throw new RuntimeException('The eazi-hr integration is off or its address is not set.');
        }

        $staff = $deduction->staff;
        if ($staff === null || $staff->eazi_hr_id === null) {
            $this->fail($deduction, 'The staff member is no longer linked to eazi-hr.');

            return;
        }

        $requestedBy = $deduction->requestedBy;
        $deduction->increment('attempts');

        try {
            $response = $this->client->request($destination, 'POST', self::PATH, [
                'external_id' => $deduction->external_id,
                'employee_external_id' => $staff->eazi_hr_id,
                'amount' => Money::of($deduction->amount),
                'currency' => $deduction->currency,
                'installments' => $deduction->installments,
                'reason' => $deduction->reason,
                'reference' => $deduction->reference,
                'requested_by' => ['name' => $requestedBy?->name, 'email' => $requestedBy?->email],
            ]);
        } catch (ConnectionException|RuntimeException $exception) {
            $this->recordError($deduction, $exception->getMessage());

            throw new RuntimeException('eazi-hr could not be reached: ' . $exception->getMessage(), previous: $exception);
        }

        if ($response->successful()) {
            // eazi-hr answers with the request's full state, so one it rejected at once (say, the employee is not on
            // its payroll) arrives already rejected with its reason.
            $deduction->forceFill(['sent_at' => now()]);
            $status = $this->applyState($deduction, $response, PayrollDeductionStatus::Pending);
            $this->logStatus($deduction, PayrollDeductionStatus::Queued, $status);

            return;
        }

        $message = $this->errorMessage($response->json('message'), $response->status());
        if ($response->status() === 429 || $response->status() === 401 || $response->serverError()) {
            $this->recordError($deduction, $message);

            throw new RuntimeException($message);
        }

        $this->fail($deduction, $message);
    }

    /**
     * Reads a sent request's status back from eazi-hr and records any change. A request eazi-hr no longer knows is
     * queued to be sent again: its external id makes the repeat safe.
     *
     * @param PayrollDeductionRequest $deduction
     *
     * @throws RuntimeException when eazi-hr could not be asked
     *
     * @return bool whether the status changed
     */
    public function poll(PayrollDeductionRequest $deduction): bool
    {
        if (! $deduction->status->isPolled()) {
            return false;
        }

        $destination = $this->integration->destination();
        if ($destination === null) {
            return false;
        }

        try {
            $response = $this->client->request($destination, 'GET', self::PATH . '/' . rawurlencode($deduction->external_id));
        } catch (ConnectionException $exception) {
            throw new RuntimeException('eazi-hr could not be reached: ' . $exception->getMessage(), previous: $exception);
        }

        $deduction->forceFill(['last_polled_at' => now()]);

        if ($response->status() === 404) {
            $old = $deduction->status;
            $deduction->forceFill(['status' => PayrollDeductionStatus::Queued, 'sent_at' => null, 'last_error' => 'eazi-hr no longer has this request; it will be sent again.'])->save();
            $this->logStatus($deduction, $old, PayrollDeductionStatus::Queued);
            $this->dispatch($deduction);

            return true;
        }

        if (! $response->successful()) {
            $deduction->forceFill(['last_error' => $this->errorMessage($response->json('message'), $response->status())])->save();

            throw new RuntimeException("eazi-hr answered {$response->status()} for deduction request {$deduction->external_id}.");
        }

        $old = $deduction->status;
        $status = $this->applyState($deduction, $response, $old);

        if ($status === $old) {
            return false;
        }

        $this->logStatus($deduction, $old, $status);

        return true;
    }

    /**
     * Records the status, recovered amount and rejection reason eazi-hr answered with, as the create and status
     * answers share one shape.
     *
     * @param PayrollDeductionRequest $deduction
     * @param Response $response
     * @param PayrollDeductionStatus $fallback
     */
    private function applyState(PayrollDeductionRequest $deduction, Response $response, PayrollDeductionStatus $fallback): PayrollDeductionStatus
    {
        $status = PayrollDeductionStatus::fromEaziHr($response->json('data.status') ?? $response->json('status')) ?? $fallback;
        $recovered = $response->json('data.recovered_amount') ?? $response->json('recovered_amount');
        $rejection = $response->json('data.rejection_reason') ?? $response->json('rejection_reason');

        $deduction->forceFill([
            'status' => $status,
            'recovered_amount' => is_numeric($recovered) ? Money::of(is_string($recovered) ? $recovered : (string) $recovered) : $deduction->recovered_amount,
            'rejection_reason' => is_string($rejection) && $rejection !== '' ? mb_substr($rejection, 0, 500) : $deduction->rejection_reason,
            'last_error' => null,
        ])->save();

        return $status;
    }

    private function fail(PayrollDeductionRequest $deduction, string $message): void
    {
        $deduction->forceFill(['status' => PayrollDeductionStatus::Failed, 'last_error' => mb_substr($message, 0, 500)])->save();
        $this->logStatus($deduction, PayrollDeductionStatus::Queued, PayrollDeductionStatus::Failed);
    }

    private function recordError(PayrollDeductionRequest $deduction, string $message): void
    {
        $deduction->forceFill(['last_error' => mb_substr($message, 0, 500)])->save();
    }

    private function errorMessage(mixed $message, int $status): string
    {
        return is_string($message) && $message !== '' ? "eazi-hr answered {$status}: {$message}" : "eazi-hr answered {$status}.";
    }

    private function logStatus(PayrollDeductionRequest $deduction, PayrollDeductionStatus $old, PayrollDeductionStatus $new): void
    {
        if ($old === $new) {
            return;
        }

        $paymentRequest = $deduction->paymentRequest()->first();
        if ($paymentRequest === null) {
            return;
        }

        activity()
            ->performedOn($paymentRequest)
            ->event('payroll_deduction.status_changed')
            ->withProperties([
                'external_id' => $deduction->external_id,
                'old_deduction_status' => $old->value,
                'new_deduction_status' => $new->value,
                'recovered_amount' => $deduction->recovered_amount,
                'rejection_reason' => $deduction->rejection_reason,
                'comment' => $new === PayrollDeductionStatus::Rejected ? $deduction->rejection_reason : ($new === PayrollDeductionStatus::Failed ? $deduction->last_error : null),
            ])
            ->log('Payroll recovery status changed');
    }
}
