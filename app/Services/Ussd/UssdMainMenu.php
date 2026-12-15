<?php

declare(strict_types=1);

namespace App\Services\Ussd;

use App\Enums\Tenant\PermissionKey;
use App\Enums\UssdStep;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\RetirementRequest;
use App\Models\Tenant\User;
use App\Models\Tenant\WorkflowInstance;
use App\Models\Tenant\WorkflowInstanceStage;
use App\Repositories\PaymentRequestRepository;
use App\Repositories\RetirementRequestRepository;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * The screens after the right PIN, in the person's own language. Runs inside their tenant, and only ever shows their
 * own records. Screens stay within 160 characters. It holds no business rules.
 */
class UssdMainMenu
{
    private const int SCREEN_LENGTH = 160;

    private const int ITEMS_PER_LIST = 5;

    private const string BACK = '0';

    private const int PURPOSE_LENGTH_ON_SCREEN = 50;

    private const int STAGES_LENGTH_ON_SCREEN = 50;

    public function __construct(
        private readonly UssdAdvanceService $advances,
        private readonly PaymentRequestRepository $requests,
        private readonly RetirementRequestRepository $retirements,
    ) {}

    /**
     * @param UssdSession $session
     * @param User $user
     * @param int $wrongPinsBefore how many wrong PINs came before the right one, so guesses by someone else don't pass unseen
     */
    public function open(UssdSession $session, User $user, int $wrongPinsBefore = 0): UssdReply
    {
        $session->step = UssdStep::MainMenu;

        return $this->ask(
            $wrongPinsBefore > 0 ? trans_choice('ussd.dial.wrong_pins_before', $wrongPinsBefore, locale: $user->preferredLocale()) : '',
            '1. ' . $this->say($user, 'request_advance'),
            '2. ' . $this->say($user, 'my_requests'),
            '3. ' . $this->say($user, 'my_retirements'),
        );
    }

    public function answer(UssdSession $session, User $user, string $text): UssdReply
    {
        return match ($session->step) {
            UssdStep::AdvanceAmount => $this->takeAmount($session, $user, $text),
            UssdStep::AdvancePurpose => $this->takePurpose($session, $user, $text),
            UssdStep::AdvanceConfirm => $this->confirmAdvance($session, $user, $text),
            UssdStep::Requests => $this->pickRequest($session, $user, $text),
            UssdStep::RequestDetail => $text === self::BACK ? $this->listRequests($session, $user) : $this->showRequest($session, $user),
            UssdStep::RetirementsMenu => $this->pickRetirementList($session, $user, $text),
            UssdStep::AdvancesToRetire => $this->pickAdvanceToRetire($session, $user, $text),
            UssdStep::AdvanceToRetireDetail => $text === self::BACK ? $this->listAdvancesToRetire($session, $user) : $this->showAdvanceToRetire($session, $user),
            UssdStep::Retirements => $this->pickRetirement($session, $user, $text),
            UssdStep::RetirementDetail => $text === self::BACK ? $this->listRetirements($session, $user) : $this->showRetirement($session, $user),
            default => match ($text) {
                '1' => $this->startAdvance($session, $user),
                '2' => $this->listRequests($session, $user),
                '3' => $this->openRetirements($session, $user),
                default => $this->open($session, $user),
            },
        };
    }

    private function startAdvance(UssdSession $session, User $user): UssdReply
    {
        $problem = $this->advances->problem($user);

        return $problem === null
            ? $this->askAmount($session, $user)
            : UssdReply::end($this->say($user, "advance_problems.{$problem->value}"));
    }

    private function askAmount(UssdSession $session, User $user, string $notice = ''): UssdReply
    {
        $session->step = UssdStep::AdvanceAmount;
        $currency = $user->staffProfile?->branch?->currency?->short_name;
        $maximum = $this->advances->maximumAmount();

        return $this->ask(
            $notice,
            $this->say($user, 'enter_amount', ['currency' => (string) $currency]),
            $maximum === null ? '' : $this->say($user, 'maximum_amount', ['amount' => $this->money($currency, $maximum)]),
            $this->back($user),
        );
    }

    private function takeAmount(UssdSession $session, User $user, string $text): UssdReply
    {
        if ($text === self::BACK) {
            return $this->open($session, $user);
        }

        // The web's limits: from 0.01 to 9999999999999.99, with at most two decimal places.
        if (preg_match('/^\d{1,13}(\.\d{1,2})?$/D', $text) !== 1 || Money::of($text) === Money::ZERO) {
            return $this->askAmount($session, $user, $this->say($user, 'wrong_amount'));
        }

        if ($this->advances->isTooMuch(Money::of($text))) {
            return $this->askAmount($session, $user, $this->say($user, 'too_much'));
        }

        $session->amount = Money::of($text);

        return $this->askPurpose($session, $user);
    }

    private function askPurpose(UssdSession $session, User $user): UssdReply
    {
        $session->step = UssdStep::AdvancePurpose;

        return $this->ask($this->say($user, 'enter_purpose'), $this->back($user));
    }

    private function takePurpose(UssdSession $session, User $user, string $text): UssdReply
    {
        if ($text === self::BACK) {
            return $this->askAmount($session, $user);
        }

        // The call itself is limited to 255 characters, which is also the web's limit for a purpose.
        $purpose = Str::squish($text);

        if ($purpose === '') {
            return $this->askPurpose($session, $user);
        }

        $session->purpose = $purpose;

        return $this->askToConfirm($session, $user);
    }

    private function askToConfirm(UssdSession $session, User $user): UssdReply
    {
        $session->step = UssdStep::AdvanceConfirm;

        return $this->ask(
            $this->say($user, 'confirm_advance', [
                'amount' => $this->money($user->staffProfile?->branch?->currency?->short_name, $session->amount),
                'purpose' => Str::limit((string) $session->purpose, self::PURPOSE_LENGTH_ON_SCREEN),
            ]),
            '1. ' . $this->say($user, 'submit'),
            '2. ' . $this->say($user, 'cancel'),
        );
    }

    private function confirmAdvance(UssdSession $session, User $user, string $text): UssdReply
    {
        if ($text === self::BACK) {
            return $this->askPurpose($session, $user);
        }

        if ($text === '2') {
            return $this->open($session, $user);
        }

        if ($text !== '1') {
            return $this->askToConfirm($session, $user);
        }

        $problem = $this->advances->problem($user);

        if ($problem !== null) {
            return UssdReply::end($this->say($user, "advance_problems.{$problem->value}"));
        }

        // The maximum may have been lowered since the amount was entered.
        if ($this->advances->isTooMuch(Money::of($session->amount))) {
            return $this->askAmount($session, $user, $this->say($user, 'too_much'));
        }

        $request = $this->advances->request($user, Money::of($session->amount), (string) $session->purpose, $session->id());
        $waitingFor = $this->waitingFor($user, $request->activeWorkflowInstance()->with('instanceStages.stage')->first());

        return UssdReply::end($this->lines($this->say($user, 'advance_submitted', ['id' => (string) $request->id]), $waitingFor));
    }

    private function listRequests(UssdSession $session, User $user): UssdReply
    {
        if (! $user->can(PermissionKey::AccessPaymentRequests->value)) {
            return $this->notAllowed($user);
        }

        $session->step = UssdStep::Requests;

        return $this->requestList($session, $user, 'my_requests', 'no_requests', $this->requests->latestOfStaff($this->staffId($user), self::ITEMS_PER_LIST));
    }

    private function pickRequest(UssdSession $session, User $user, string $text): UssdReply
    {
        if ($text === self::BACK) {
            return $this->open($session, $user);
        }

        return $this->pick($session, $text) ? $this->showRequest($session, $user) : $this->listRequests($session, $user);
    }

    private function showRequest(UssdSession $session, User $user): UssdReply
    {
        $request = $this->chosenRequest($session, $user);

        if ($request === null) {
            return $this->listRequests($session, $user);
        }

        $session->step = UssdStep::RequestDetail;

        return $this->ask(
            $this->say($user, "request_titles.{$request->type}", ['id' => (string) $request->id]),
            $this->money($request->currency?->short_name, $request->total_amount),
            $this->waitingFor($user, $request->activeWorkflowInstance) ?: $this->say($user, "request_statuses.{$request->status}"),
            $this->back($user),
        );
    }

    private function openRetirements(UssdSession $session, User $user): UssdReply
    {
        if (! $user->can(PermissionKey::AccessRetirementRequests->value)) {
            return $this->notAllowed($user);
        }

        $session->step = UssdStep::RetirementsMenu;

        return $this->ask(
            '1. ' . $this->say($user, 'advances_to_retire') . ' (' . $this->requests->countAdvancesToRetire($this->staffId($user)) . ')',
            '2. ' . $this->say($user, 'submitted_retirements'),
            $this->back($user),
        );
    }

    private function pickRetirementList(UssdSession $session, User $user, string $text): UssdReply
    {
        return match ($text) {
            '1' => $this->listAdvancesToRetire($session, $user),
            '2' => $this->listRetirements($session, $user),
            self::BACK => $this->open($session, $user),
            default => $this->openRetirements($session, $user),
        };
    }

    private function listAdvancesToRetire(UssdSession $session, User $user): UssdReply
    {
        if (! $user->can(PermissionKey::AccessPaymentRequests->value)) {
            return $this->notAllowed($user);
        }

        $session->step = UssdStep::AdvancesToRetire;

        return $this->requestList($session, $user, 'advances_to_retire', 'no_advances_to_retire', $this->requests->latestAdvancesToRetire($this->staffId($user), self::ITEMS_PER_LIST));
    }

    private function pickAdvanceToRetire(UssdSession $session, User $user, string $text): UssdReply
    {
        if ($text === self::BACK) {
            return $this->openRetirements($session, $user);
        }

        return $this->pick($session, $text) ? $this->showAdvanceToRetire($session, $user) : $this->listAdvancesToRetire($session, $user);
    }

    private function showAdvanceToRetire(UssdSession $session, User $user): UssdReply
    {
        $advance = $this->chosenRequest($session, $user);

        if ($advance === null) {
            return $this->listAdvancesToRetire($session, $user);
        }

        $session->step = UssdStep::AdvanceToRetireDetail;

        return $this->ask(
            $this->say($user, 'advance_paid', [
                'id' => (string) $advance->id,
                'amount' => $this->money($advance->currency?->short_name, $advance->total_amount),
                'date' => $this->date($user, $advance->disbursed_at),
            ]),
            $this->say($user, 'retire_on_web'),
            $this->back($user),
        );
    }

    private function listRetirements(UssdSession $session, User $user): UssdReply
    {
        if (! $user->can(PermissionKey::AccessRetirementRequests->value)) {
            return $this->notAllowed($user);
        }

        $retirements = $this->retirements->latestOfStaff($this->staffId($user), self::ITEMS_PER_LIST)->values();
        $session->step = UssdStep::Retirements;
        $session->itemIds = array_values($retirements->map(fn(RetirementRequest $retirement): int => $retirement->id)->all());

        return $this->ask(
            $this->say($user, $retirements->isEmpty() ? 'no_retirements' : 'submitted_retirements'),
            ...$retirements->map(fn(RetirementRequest $retirement, int $position): string => ($position + 1) . '. ' . $this->say($user, 'retirement_line', [
                'id' => (string) $retirement->id,
                'advance' => (string) $retirement->payment_request_id,
            ]))->all(),
            ...[$this->back($user)],
        );
    }

    private function pickRetirement(UssdSession $session, User $user, string $text): UssdReply
    {
        if ($text === self::BACK) {
            return $this->openRetirements($session, $user);
        }

        return $this->pick($session, $text) ? $this->showRetirement($session, $user) : $this->listRetirements($session, $user);
    }

    private function showRetirement(UssdSession $session, User $user): UssdReply
    {
        $id = $session->itemIds[0] ?? null;
        $retirement = $id === null || ! $user->can(PermissionKey::AccessRetirementRequests->value)
            ? null
            : $this->retirements->findOfStaff($id, $this->staffId($user));

        if ($retirement === null) {
            return $this->listRetirements($session, $user);
        }

        $session->step = UssdStep::RetirementDetail;

        return $this->ask(
            $this->say($user, 'retirement_title', ['id' => (string) $retirement->id, 'advance' => (string) $retirement->payment_request_id]),
            $this->waitingFor($user, $retirement->activeWorkflowInstance) ?: $this->say($user, "retirement_statuses.{$retirement->status}"),
            $this->difference($user, $retirement),
            $this->back($user),
        );
    }

    /** What is still to be paid back or paid out, once the retirement is approved. */
    private function difference(User $user, RetirementRequest $retirement): string
    {
        if ($retirement->status !== 'approved' || ! in_array($retirement->difference_type, ['refund_to_company', 'pay_to_staff'], true)) {
            return '';
        }

        return $this->say($user, "differences.{$retirement->difference_type}", [
            'amount' => $this->money($retirement->paymentRequest?->currency?->short_name, $retirement->difference_amount),
        ]);
    }

    /**
     * @param UssdSession $session
     * @param User $user
     * @param string $title
     * @param string $whenEmpty
     * @param Collection<int, PaymentRequest> $requests
     */
    private function requestList(UssdSession $session, User $user, string $title, string $whenEmpty, Collection $requests): UssdReply
    {
        $requests = $requests->values();
        $session->itemIds = array_values($requests->map(fn(PaymentRequest $request): int => $request->id)->all());

        $screen = fn(bool $withAmounts): string => $this->lines(
            $this->say($user, $requests->isEmpty() ? $whenEmpty : $title),
            ...$requests->map(fn(PaymentRequest $request, int $position): string => ($position + 1) . ". #{$request->id}"
                . ($withAmounts ? ' ' . $this->money($request->currency?->short_name, $request->total_amount) : ''))->all(),
            ...[$this->back($user)],
        );

        // Five very large amounts don't fit; the amount is also on the next screen.
        return UssdReply::ask(mb_strlen($screen(true)) <= self::SCREEN_LENGTH ? $screen(true) : $screen(false));
    }

    /** Keeps only the chosen item, so its screen can be shown again. The caller types a position, never a record's number. */
    private function pick(UssdSession $session, string $text): bool
    {
        $id = preg_match('/^[1-9]$/D', $text) === 1 ? ($session->itemIds[(int) $text - 1] ?? null) : null;

        if ($id === null) {
            return false;
        }

        $session->itemIds = [$id];

        return true;
    }

    private function chosenRequest(UssdSession $session, User $user): PaymentRequest|null
    {
        $id = $session->itemIds[0] ?? null;

        return $id === null || ! $user->can(PermissionKey::AccessPaymentRequests->value)
            ? null
            : $this->requests->findOfStaff($id, $this->staffId($user));
    }

    /** The stage or stages a request is waiting on, or an empty string when it isn't waiting on any. */
    private function waitingFor(User $user, WorkflowInstance|null $instance): string
    {
        $stages = $instance?->instanceStages
            ->whereIn('status', ['active', 'blocked'])
            ->map(fn(WorkflowInstanceStage $stage): string => (string) $stage->stage?->name)
            ->implode(', ') ?? '';

        return $stages === '' ? '' : $this->say($user, 'waiting_for', ['stage' => Str::limit($stages, self::STAGES_LENGTH_ON_SCREEN)]);
    }

    private function notAllowed(User $user): UssdReply
    {
        return UssdReply::end($this->say($user, 'not_allowed'));
    }

    private function staffId(User $user): int
    {
        return (int) $user->staffProfile?->id;
    }

    private function money(string|null $currency, mixed $amount): string
    {
        return trim($currency . ' ' . number_format((float) Money::of($amount), 2));
    }

    private function date(User $user, CarbonInterface|null $date): string
    {
        return $date?->locale($user->preferredLocale() ?? UssdMenu::LOCALE_BEFORE_PIN)->translatedFormat('d M') ?? '';
    }

    private function back(User $user): string
    {
        return self::BACK . '. ' . $this->say($user, 'back');
    }

    private function ask(string ...$lines): UssdReply
    {
        return UssdReply::ask($this->lines(...$lines));
    }

    private function lines(string ...$lines): string
    {
        return implode("\n", array_filter($lines, static fn(string $line): bool => $line !== ''));
    }

    /**
     * @param User $user
     * @param string $key
     * @param array<string, string> $replace
     */
    private function say(User $user, string $key, array $replace = []): string
    {
        return __("ussd.dial.{$key}", $replace, $user->preferredLocale());
    }
}
