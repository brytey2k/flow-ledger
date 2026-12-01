<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant\Auth;

use App\Enums\Tenant\UserStatus;
use App\Http\Controllers\Web\Auth\MfaChallengeController as BaseMfaChallengeController;
use App\Models\Landlord\User as LandlordUser;
use App\Models\Tenant\User;
use App\Services\AccountLockoutReporter;
use App\Services\LoginAttemptLimiter;
use App\Services\MfaChallenge;
use App\Services\MfaService;
use App\Services\SignInCompleter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use LogicException;

class MfaChallengeController extends BaseMfaChallengeController
{
    public function __construct(
        MfaChallenge $challenge,
        MfaService $mfa,
        LoginAttemptLimiter $limiter,
        private readonly AccountLockoutReporter $lockoutReporter,
        private readonly SignInCompleter $signInCompleter,
    ) {
        parent::__construct($challenge, $mfa, $limiter);
    }

    protected function guard(): string
    {
        return 'web';
    }

    protected function limiterScope(): string
    {
        return $this->limiter->tenantScope();
    }

    protected function loginRoute(): string
    {
        return 'login';
    }

    /** @return view-string */
    protected function view(): string
    {
        return 'tenant.auth.mfa-challenge';
    }

    /** Only an account that may still sign in: one invited or suspended mid sign-in does not get through. */
    protected function findUser(int $id): User|null
    {
        return User::query()->whereKey($id)->where('status', UserStatus::Active)->first();
    }

    protected function reportLockout(Request $request, string $email): void
    {
        $this->lockoutReporter->tenant($email, $request);
    }

    protected function signIn(Request $request, LandlordUser|User $user, bool $remember): RedirectResponse
    {
        if (! $user instanceof User) {
            throw new LogicException('A workspace sign-in needs a workspace user.');
        }

        return $this->signInCompleter->tenant($request, $user, $remember);
    }
}
