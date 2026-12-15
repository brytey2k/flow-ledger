<?php

declare(strict_types=1);

namespace App\Services\Ussd;

use App\Enums\UssdSessionOutcome;
use App\Enums\UssdStep;
use App\Models\Landlord\PhoneAccount;
use App\Models\Landlord\UssdChannel;
use App\Services\PhoneAccountService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * Takes a caller as far as the right PIN: activation, choosing an organisation on a shared code, then the PIN itself.
 * UssdMainMenu takes over from there. Screens stay within 160 characters. It holds no business rules.
 */
class UssdMenu
{
    /** The caller's language isn't known until they have entered their PIN. */
    public const string LOCALE_BEFORE_PIN = 'en';

    private const int ORGANISATIONS_PER_PAGE = 5;

    private const string MORE = '6';

    private const string BACK_OR_SKIP = '0';

    private const int NAME_LENGTH = 20;

    public function __construct(
        private readonly UssdDirectory $directory,
        private readonly PhoneAccountService $accounts,
        private readonly UssdMainMenu $mainMenu,
    ) {}

    public function start(UssdChannel $channel, UssdSession $session): UssdReply
    {
        if ($this->directory->awaitingActivation($channel, $session->phone)->isNotEmpty()) {
            $session->step = UssdStep::Activate;

            return UssdReply::ask($this->activationScreen($channel, $session));
        }

        return $this->chooseOrganisation($channel, $session);
    }

    public function answer(UssdChannel $channel, UssdSession $session, #[SensitiveParameter] string $text): UssdReply
    {
        return match ($session->step) {
            UssdStep::Activate => $this->activate($channel, $session, $text),
            UssdStep::ChooseOrganisation => $this->pickOrganisation($channel, $session, $text),
            UssdStep::Pin => $this->checkPin($channel, $session, $text),
            null => $this->notRegistered(),
            default => $this->answerMainMenu($channel, $session, $text),
        };
    }

    private function activate(UssdChannel $channel, UssdSession $session, #[SensitiveParameter] string $text): UssdReply
    {
        if ($text === self::BACK_OR_SKIP) {
            return $this->chooseOrganisation($channel, $session);
        }

        // Anything but six digits is a slip, not a guess, so it doesn't use up an attempt.
        if (preg_match('/^\d{6}$/D', $text) !== 1) {
            return UssdReply::ask($this->say('six_digits') . "\n" . $this->activationScreen($channel, $session));
        }

        $account = $this->accounts->activate($this->directory->awaitingActivation($channel, $session->phone), $text);

        if ($account !== null) {
            $session->tenantId = $account->tenant_id;

            return UssdReply::end($this->say('activated', ['organisation' => $this->shortName($account)]));
        }

        return $this->directory->awaitingActivation($channel, $session->phone)->isEmpty()
            ? UssdReply::end($this->say('activation_void'))
            : UssdReply::ask($this->say('wrong_code') . "\n" . $this->activationScreen($channel, $session));
    }

    private function activationScreen(UssdChannel $channel, UssdSession $session): string
    {
        $canSkip = $this->directory->usable($channel, $session->phone)->isNotEmpty();

        return $this->say('enter_code') . ($canSkip ? "\n" . $this->say('skip') : '');
    }

    private function chooseOrganisation(UssdChannel $channel, UssdSession $session): UssdReply
    {
        $accounts = $this->directory->usable($channel, $session->phone);

        if ($accounts->isEmpty()) {
            return $this->notRegistered();
        }

        if ($accounts->count() === 1) {
            return $this->askForPin($session, $accounts->firstOrFail());
        }

        $session->step = UssdStep::ChooseOrganisation;
        $session->accountIds = array_values($accounts->map(fn(PhoneAccount $account): int => $account->id)->all());

        return $this->organisationScreen($session);
    }

    private function pickOrganisation(UssdChannel $channel, UssdSession $session, string $text): UssdReply
    {
        if ($text === self::MORE && $this->hasMorePages($session)) {
            $session->page++;

            return $this->organisationScreen($session);
        }

        if ($text === self::BACK_OR_SKIP && $session->page > 0) {
            $session->page--;

            return $this->organisationScreen($session);
        }

        $position = ctype_digit($text) ? (int) $text - 1 : -1;
        $accountId = $this->accountIdsOnPage($session)->get($position);

        if ($accountId === null) {
            return $this->organisationScreen($session);
        }

        $account = PhoneAccount::query()->with('tenant')->find($accountId);

        return $account === null || ! $account->isActivated() || $this->directory->userFor($channel, $account) === null
            ? $this->notRegistered()
            : $this->askForPin($session, $account);
    }

    private function organisationScreen(UssdSession $session): UssdReply
    {
        $ids = $this->accountIdsOnPage($session);
        $accounts = PhoneAccount::query()->with('tenant')->findMany($ids->all())->keyBy('id');
        $lines = [$this->say('choose_organisation')];

        foreach ($ids as $position => $id) {
            $account = $accounts->get($id);
            $lines[] = ($position + 1) . '. ' . ($account === null ? '-' : $this->shortName($account));
        }

        if ($this->hasMorePages($session)) {
            $lines[] = self::MORE . '. ' . $this->say('more');
        }

        if ($session->page > 0) {
            $lines[] = self::BACK_OR_SKIP . '. ' . $this->say('back');
        }

        return UssdReply::ask(implode("\n", $lines));
    }

    /** @return Collection<int, int> */
    private function accountIdsOnPage(UssdSession $session): Collection
    {
        return collect($session->accountIds)->forPage($session->page + 1, self::ORGANISATIONS_PER_PAGE)->values();
    }

    private function hasMorePages(UssdSession $session): bool
    {
        return count($session->accountIds) > ($session->page + 1) * self::ORGANISATIONS_PER_PAGE;
    }

    private function askForPin(UssdSession $session, PhoneAccount $account): UssdReply
    {
        $session->tenantId = $account->tenant_id;
        $session->accountId = $account->id;

        if ($account->isLocked()) {
            return $this->locked();
        }

        $session->step = UssdStep::Pin;

        return UssdReply::ask($this->pinScreen($account));
    }

    private function checkPin(UssdChannel $channel, UssdSession $session, #[SensitiveParameter] string $text): UssdReply
    {
        $account = PhoneAccount::query()->with('tenant')->find($session->accountId);
        $user = $account === null ? null : $this->directory->userFor($channel, $account);

        if ($account === null || $user === null) {
            return $this->notRegistered();
        }

        // Anything but four digits is a slip, not a guess, so it doesn't use up an attempt.
        if (preg_match('/^\d{4}$/D', $text) !== 1) {
            return UssdReply::ask($this->say('four_digits') . "\n" . $this->pinScreen($account));
        }

        if ($this->accounts->verifyPin($account, $text)) {
            $session->activatedAt = $account->activated_at?->getTimestamp();
            $wrongPinsBefore = $account->failed_pin_attempts - 1;

            /** @var UssdReply $reply */
            $reply = $account->tenant->run(fn(): UssdReply => $this->mainMenu->open($session, $user, $wrongPinsBefore));

            return $reply;
        }

        $account->refresh();

        return match (true) {
            $account->isLocked() => $this->locked(),
            ! $account->isActivated() => $this->notRegistered(),
            default => UssdReply::ask(trans_choice('ussd.dial.wrong_pin', PhoneAccount::MAX_PIN_ATTEMPTS - $account->failed_pin_attempts, locale: self::LOCALE_BEFORE_PIN) . "\n" . $this->pinScreen($account)),
        };
    }

    /** The account is looked up again on every call, so access taken away during a session ends it. */
    private function answerMainMenu(UssdChannel $channel, UssdSession $session, string $text): UssdReply
    {
        $account = PhoneAccount::query()->with('tenant')->find($session->accountId);
        $user = $account === null || ! $account->isActivated() ? null : $this->directory->userFor($channel, $account);

        if ($account === null || $user === null) {
            return $this->notRegistered();
        }

        if ($account->isLocked()) {
            return $this->locked();
        }

        // Activated again since, with a new PIN that this caller hasn't entered.
        if ($account->activated_at?->getTimestamp() !== $session->activatedAt) {
            return UssdReply::end($this->say('expired'));
        }

        /** @var UssdReply $reply */
        $reply = $account->tenant->run(fn(): UssdReply => $this->mainMenu->answer($session, $user, $text));

        return $reply;
    }

    private function pinScreen(PhoneAccount $account): string
    {
        return $this->shortName($account) . "\n" . $this->say('enter_pin');
    }

    /** The same words whatever the reason, so a caller learns nothing about other organisations. */
    private function notRegistered(): UssdReply
    {
        return UssdReply::end($this->say('not_registered'), UssdSessionOutcome::NotRegistered);
    }

    private function locked(): UssdReply
    {
        return UssdReply::end($this->say('locked'), UssdSessionOutcome::Locked);
    }

    private function shortName(PhoneAccount $account): string
    {
        return Str::limit($this->directory->organisationName($account), self::NAME_LENGTH, '');
    }

    /**
     * @param string $key
     * @param array<string, string> $replace
     * @param string|null $locale
     */
    private function say(string $key, array $replace = [], string|null $locale = self::LOCALE_BEFORE_PIN): string
    {
        return __("ussd.dial.{$key}", $replace, $locale);
    }
}
