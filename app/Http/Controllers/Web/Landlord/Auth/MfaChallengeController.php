<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Landlord\Auth;

use App\Http\Controllers\Web\Auth\MfaChallengeController as BaseMfaChallengeController;
use App\Models\Landlord\User;
use App\Models\Tenant\User as TenantUser;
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
        return 'landlord';
    }

    protected function limiterScope(): string
    {
        return 'landlord';
    }

    protected function loginRoute(): string
    {
        return 'landlord.login';
    }

    /** @return view-string */
    protected function view(): string
    {
        return 'landlord.auth.mfa-challenge';
    }

    protected function findUser(int $id): User|null
    {
        return User::query()->find($id);
    }

    protected function reportLockout(Request $request, string $email): void
    {
        $this->lockoutReporter->landlord($email, $request);
    }

    protected function signIn(Request $request, TenantUser|User $user, bool $remember): RedirectResponse
    {
        if (! $user instanceof User) {
            throw new LogicException('A console sign-in needs a sys-admin.');
        }

        return $this->signInCompleter->landlord($request, $user, $remember);
    }
}
