<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PhoneAccountEvent;
use App\Enums\PhoneAccountStatus;
use App\Enums\UssdSetupProblem;
use App\Models\Landlord\PhoneAccount;
use App\Models\Tenant;
use App\Models\Tenant\Staff;
use App\Models\Tenant\User;
use App\Notifications\PhoneAccountNotification;
use App\Support\PhoneNumberFormatter;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;
use SensitiveParameter;
use Throwable;

/**
 * The phone numbers people dial in from, and their PINs. Someone sets a PIN on the web, then proves they hold the phone
 * by dialling a code from it; until then, and after too many wrong PINs, the account doesn't work.
 *
 * Attempts are counted in the database before anything is checked, with one conditional update, so parallel sessions
 * can't get extra guesses.
 */
class PhoneAccountService
{
    public const int ACTIVATION_MINUTES = 10;

    public function __construct(private readonly UssdChannelService $channels) {}

    /** What stops this user from setting up USSD, if anything. */
    public function setupProblem(User $user): UssdSetupProblem|null
    {
        $staff = $user->staffProfile;

        return match (true) {
            $staff === null => UssdSetupProblem::NoStaffRecord,
            $staff->branch_id === null => UssdSetupProblem::NoBranch,
            $staff->phone === null || $staff->phone === '' => UssdSetupProblem::NoPhone,
            ! PhoneNumberFormatter::isGhanaNumber($staff->phone) => UssdSetupProblem::NotGhanaNumber,
            Staff::query()->where('phone', $staff->phone)->whereKeyNot($staff->id)->exists() => UssdSetupProblem::SharedNumber,
            $this->channels->dialableBy($this->currentTenant())->isEmpty() => UssdSetupProblem::NoCodes,
            default => null,
        };
    }

    /** The user's account for the number now on their staff record. */
    public function accountOf(User $user): PhoneAccount|null
    {
        return PhoneAccount::query()
            ->where('tenant_id', $this->currentTenant()->tenantId())
            ->where('user_id', $user->id)
            ->where('phone', $user->staffProfile?->phone)
            ->first();
    }

    public function status(PhoneAccount|null $account): PhoneAccountStatus
    {
        return match (true) {
            $account === null => PhoneAccountStatus::Off,
            $account->isActivated() && $account->isLocked() => PhoneAccountStatus::Locked,
            $account->isActivated() => PhoneAccountStatus::Active,
            $account->isAwaitingActivation() => PhoneAccountStatus::Pending,
            default => PhoneAccountStatus::Expired,
        };
    }

    /**
     * Sets a PIN and starts activation. Any earlier PIN stops working at once, and dialling in works again only when the
     * code returned here is entered from the phone.
     *
     * @param User $user
     * @param string $pin
     *
     * @return string the 6-digit activation code, which is stored only as a hash
     */
    public function startActivation(User $user, #[SensitiveParameter] string $pin): string
    {
        $phone = $user->staffProfile?->phone;
        if ($phone === null || $this->setupProblem($user) !== null) {
            throw new LogicException('This user cannot set up USSD.');
        }

        $tenantId = $this->currentTenant()->tenantId();
        $wasActivated = $this->accountOf($user)?->isActivated() ?? false;
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::connection((new PhoneAccount())->getConnectionName())->transaction(function () use ($user, $tenantId, $phone, $pin, $code): void {
            // Left behind if the number moved here from someone else's staff record without the clean-up running.
            PhoneAccount::query()->where('tenant_id', $tenantId)->where('phone', $phone)->where('user_id', '!=', $user->id)->delete();

            PhoneAccount::query()->updateOrCreate(['tenant_id' => $tenantId, 'user_id' => $user->id], [
                'phone' => $phone,
                'pin' => Hash::make($pin),
                'failed_pin_attempts' => 0,
                'locked_at' => null,
                'activation_code' => Hash::make($code),
                'activation_expires_at' => now()->addMinutes(self::ACTIVATION_MINUTES),
                'activation_attempts' => 0,
                'activated_at' => null,
            ]);
        });

        if ($wasActivated) {
            $this->announce($user, PhoneAccountEvent::PinChanged);
        }

        return $code;
    }

    /**
     * The accounts waiting for a code from this number. More than one only when someone is setting up USSD in several
     * organisations at once, which matters on a shared code.
     *
     * @param string $phone
     *
     * @return Collection<int, PhoneAccount>
     */
    public function awaitingActivation(string $phone): Collection
    {
        return PhoneAccount::query()
            ->where('phone', $phone)
            ->whereNotNull('activation_code')
            ->where('activation_expires_at', '>', now())
            ->where('activation_attempts', '<', PhoneAccount::MAX_ACTIVATION_ATTEMPTS)
            ->orderBy('id')
            ->get();
    }

    /**
     * Activates the account the code belongs to. The caller passes the accounts waiting for the number that dialled, so
     * the right code from another phone finds nothing. A wrong code counts against all of them.
     *
     * @param Collection<int, PhoneAccount> $waiting
     * @param string $code
     */
    public function activate(Collection $waiting, #[SensitiveParameter] string $code): PhoneAccount|null
    {
        $counted = $waiting->filter(fn(PhoneAccount $account): bool => PhoneAccount::query()
            ->whereKey($account->id)
            ->where('activation_code', $account->activation_code)
            ->where('activation_expires_at', '>', now())
            ->where('activation_attempts', '<', PhoneAccount::MAX_ACTIVATION_ATTEMPTS)
            ->increment('activation_attempts') === 1);

        $account = $counted->first(fn(PhoneAccount $account): bool => Hash::check($code, (string) $account->activation_code));

        if ($account === null || $this->currentUser($account) === null) {
            return null;
        }

        $activated = PhoneAccount::query()->whereKey($account->id)->where('activation_code', $account->activation_code)->update([
            'activation_code' => null,
            'activation_expires_at' => null,
            'activation_attempts' => 0,
            'activated_at' => now(),
        ]) === 1;

        if (! $activated) {
            return null;
        }

        // It was the right code, so it wasn't a wrong guess at the others.
        PhoneAccount::query()->whereKey($counted->except([$account->id])->modelKeys())->where('activation_attempts', '>', 0)->decrement('activation_attempts');
        $this->announceFor($account, PhoneAccountEvent::Activated);

        return $account->refresh();
    }

    /**
     * Checks the PIN of an activated account. The fifth wrong one in a row locks it until a new PIN is set on the web.
     * Afterwards the account's `failed_pin_attempts` still counts this try and the wrong ones before it.
     *
     * @param PhoneAccount $account
     * @param string $pin
     */
    public function verifyPin(PhoneAccount $account, #[SensitiveParameter] string $pin): bool
    {
        $counted = PhoneAccount::query()
            ->whereKey($account->id)
            ->whereNotNull('activated_at')
            ->whereNull('locked_at')
            ->where('failed_pin_attempts', '<', PhoneAccount::MAX_PIN_ATTEMPTS)
            ->increment('failed_pin_attempts') === 1;

        if (! $counted) {
            return false;
        }

        $account->refresh();

        if (Hash::check($pin, $account->pin)) {
            return PhoneAccount::query()->whereKey($account->id)->whereNotNull('activated_at')->whereNull('locked_at')->update(['failed_pin_attempts' => 0]) === 1;
        }

        $locked = PhoneAccount::query()
            ->whereKey($account->id)
            ->whereNull('locked_at')
            ->where('failed_pin_attempts', '>=', PhoneAccount::MAX_PIN_ATTEMPTS)
            ->update(['locked_at' => now()]) === 1;

        if ($locked) {
            $this->announceFor($account, PhoneAccountEvent::Locked);
        }

        return false;
    }

    /**
     * The user behind an account, if it may still be used: they are active, and their staff record has a branch and
     * still has this number. Checked on every dial, so a suspended user or a changed number stops working at once.
     *
     * @param PhoneAccount $account
     */
    public function currentUser(PhoneAccount $account): User|null
    {
        return $this->inTenantOf($account, static function () use ($account): User|null {
            $user = User::query()->with('staffProfile')->find($account->user_id);
            $staff = $user?->staffProfile;

            return $user !== null && $user->isActive() && $staff !== null && $staff->branch_id !== null && $staff->phone === $account->phone ? $user : null;
        });
    }

    /** The user turns USSD off for themselves. */
    public function turnOff(User $user): void
    {
        if ($this->forgetUser($user->id)) {
            $this->announce($user, PhoneAccountEvent::TurnedOff);
        }
    }

    /** Removes a user's account because their number changed, or they or their staff record were deleted. */
    public function forgetUser(int $userId): bool
    {
        return PhoneAccount::query()->where('tenant_id', $this->currentTenant()->tenantId())->where('user_id', $userId)->toBase()->delete() > 0;
    }

    /** Removes all of a tenant's accounts, for a reset: its user ids are about to belong to other people. */
    public function forgetTenant(Tenant $tenant): void
    {
        PhoneAccount::query()->where('tenant_id', $tenant->tenantId())->delete();
    }

    private function announceFor(PhoneAccount $account, PhoneAccountEvent $event): void
    {
        $this->inTenantOf($account, function () use ($account, $event): void {
            $user = User::query()->find($account->user_id);

            if ($user !== null) {
                $this->announce($user, $event);
            }
        });
    }

    /**
     * Logs the change and emails the user. A failure in either is reported but doesn't undo the change.
     *
     * @param User $user
     * @param PhoneAccountEvent $event
     */
    private function announce(User $user, PhoneAccountEvent $event): void
    {
        try {
            activity('auth')->event("ussd.{$event->value}")->performedOn($user)->causedBy($user)->log($event->logMessage());

            $workspace = tenant('name');
            $user->notify(new PhoneAccountNotification(
                event: $event,
                workspaceName: is_string($workspace) && $workspace !== '' ? $workspace : config()->string('app.name'),
                happenedAt: now()->toImmutable(),
            ));
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * @template TResult
     *
     * @param PhoneAccount $account
     * @param callable(): TResult $callback
     *
     * @return TResult
     */
    private function inTenantOf(PhoneAccount $account, callable $callback): mixed
    {
        return $account->tenant->run($callback);
    }

    private function currentTenant(): Tenant
    {
        $tenant = tenant();

        return $tenant instanceof Tenant ? $tenant : throw new LogicException('This needs a tenant.');
    }
}
