<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Auth;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Auth\MfaChallengeProps;
use App\Http\Requests\Auth\MfaChallengeRequest;
use App\Models\Landlord\User as LandlordUser;
use App\Models\Tenant\User as TenantUser;
use App\Services\LoginAttemptLimiter;
use App\Services\MfaChallenge;
use App\Services\MfaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The second step of a password sign-in for an account with two-step verification: a code from the authenticator
 * app, or one of the recovery codes. Shared by the sys-admin console and workspaces. Every wrong code counts against
 * the account like a wrong password (LoginAttemptLimiter), so a stolen password does not buy unlimited guesses.
 */
abstract class MfaChallengeController extends Controller
{
    public function __construct(
        protected readonly MfaChallenge $challenge,
        protected readonly MfaService $mfa,
        protected readonly LoginAttemptLimiter $limiter,
    ) {}

    /** The auth guard: 'landlord' or 'web'. */
    abstract protected function guard(): string;

    /** The LoginAttemptLimiter scope the password step uses. */
    abstract protected function limiterScope(): string;

    abstract protected function loginRoute(): string;

    /** The Inertia page of the code step. */
    abstract protected function page(): string;

    abstract protected function findUser(int $id): LandlordUser|TenantUser|null;

    /** Records the account being locked by this wrong code. */
    abstract protected function reportLockout(Request $request, string $email): void;

    /** Signs the user in and says where they go next. */
    abstract protected function signIn(Request $request, LandlordUser|TenantUser $user, bool $remember): RedirectResponse;

    public function show(Request $request): RedirectResponse|Response
    {
        $pending = $this->challenge->pending($request, $this->guard());

        if ($pending === null || $this->findUser($pending['user_id']) === null) {
            return $this->restart($request, __('two_step.sign_in_expired'));
        }

        $recoveryCode = $request->old('recovery_code');

        return Inertia::render($this->page(), new MfaChallengeProps(
            recoveryCode: is_string($recoveryCode) && $recoveryCode !== '' ? $recoveryCode : null,
        ));
    }

    public function verify(MfaChallengeRequest $request): RedirectResponse
    {
        $pending = $this->challenge->pending($request, $this->guard());
        $user = $pending === null ? null : $this->findUser($pending['user_id']);

        if ($pending === null || $user === null) {
            return $this->restart($request, __('two_step.sign_in_expired'));
        }

        // Locked (by wrong codes here or wrong passwords elsewhere): start again from the sign-in page, which says how
        // long to wait.
        $scope = $this->limiterScope();
        $attempts = $this->limiter->reserve($scope, $user->email);
        if ($this->limiter->isOverLimit($attempts)) {
            return $this->restart($request, __('auth.account_locked', ['minutes' => $this->limiter->minutesUntilUnlocked($scope, $user->email)]));
        }

        $verified = $request->usingRecoveryCode()
            ? $this->mfa->useRecoveryCode($user, $request->submittedCode())
            : $this->mfa->verify($user, $request->submittedCode());

        if (! $verified) {
            if ($this->limiter->isFinalAttempt($attempts)) {
                $this->reportLockout($request, $user->email);
            }

            if (! $this->challenge->recordFailure($request, $this->guard())) {
                return $this->restart($request, __('two_step.too_many_attempts'));
            }

            // Keep the form in the mode the person used, so a recovery code is not answered with advice about the app.
            return $request->usingRecoveryCode()
                ? back()->withInput($request->only('recovery_code'))->withErrors(['recovery_code' => __('two_step.wrong_recovery_code')])
                : back()->withErrors(['code' => __('two_step.wrong_code')]);
        }

        $this->challenge->clear($request, $this->guard());
        $this->limiter->clear($scope, $user->email);

        return $this->signIn($request, $user, $pending['remember']);
    }

    public function cancel(Request $request): RedirectResponse
    {
        $this->challenge->clear($request, $this->guard());

        return redirect()->route($this->loginRoute());
    }

    private function restart(Request $request, string $message): RedirectResponse
    {
        $this->challenge->clear($request, $this->guard());

        return redirect()->route($this->loginRoute())->withErrors(['email' => $message]);
    }
}
