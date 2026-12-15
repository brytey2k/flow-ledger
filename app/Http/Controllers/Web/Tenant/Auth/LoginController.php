<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant\Auth;

use App\Enums\SsoError;
use App\Enums\Tenant\UserStatus;
use App\Features\DelegateIdentityToIdp;
use App\Features\LocalAuth;
use App\Features\VerifyLoginWithIdp;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Auth\TenantLoginProps;
use App\Http\Inertia\SessionErrors;
use App\Models\Tenant\User;
use App\Services\AccountLockoutReporter;
use App\Services\IdpAccessVerificationService;
use App\Services\LoginAttemptLimiter;
use App\Services\MfaChallenge;
use App\Services\SignInCompleter;
use App\Support\Auth\IdpEndSession;
use App\Support\Auth\IdpSignIn;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Pennant\Feature;
use LogicException;

class LoginController extends Controller
{
    public function __construct(
        private readonly IdpAccessVerificationService $idpAccessVerification,
        private readonly LoginAttemptLimiter $loginAttemptLimiter,
        private readonly AccountLockoutReporter $lockoutReporter,
        private readonly MfaChallenge $mfaChallenge,
        private readonly SignInCompleter $signInCompleter,
    ) {}

    public function showLoginForm(Request $request): Response
    {
        // Pages seen before signing out or timing out can't be read again with the Back button.
        Inertia::clearHistory();

        return Inertia::render('Auth/Tenant/Login', new TenantLoginProps(
            localAuthEnabled: Feature::for(tenant())->active(LocalAuth::class),
            identityDelegated: Feature::for(tenant())->active(DelegateIdentityToIdp::class),
            ssoEnabled: Route::has('sso.redirect'),
            errorMessages: SessionErrors::for('*'),
            // Only a known code is shown, as its fixed message: free text in the link is ignored.
            ssoError: SsoError::messageFor($request->query('sso_error')),
            ssoSignOutUrl: IdpEndSession::signOutReminderUrl($request),
        ));
    }

    public function login(Request $request): RedirectResponse
    {
        abort_unless(Feature::for(tenant())->active(LocalAuth::class), 403);

        /** @var array{email: string, password: string} $credentials */
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $scope = $this->loginAttemptLimiter->tenantScope();
        $attempts = $this->loginAttemptLimiter->reserve($scope, $credentials['email']);

        if ($this->loginAttemptLimiter->isOverLimit($attempts)) {
            return back()->withErrors([
                'email' => __('auth.account_locked', ['minutes' => $this->loginAttemptLimiter->minutesUntilUnlocked($scope, $credentials['email'])]),
            ])->onlyInput('email');
        }

        // Check the password without signing in: with two-step verification on, the code page signs in instead, so
        // nothing (not even a "remember me" cookie) is issued on the password alone.
        $guard = Auth::guard('web');
        if (! $guard instanceof SessionGuard) {
            throw new LogicException('The web guard must be a session guard.');
        }
        $user = $guard->validate($credentials) ? $guard->getLastAttempted() : null;

        if (! $user instanceof User) {
            if ($this->loginAttemptLimiter->isFinalAttempt($attempts)) {
                $this->lockoutReporter->tenant($credentials['email'], $request);
            }

            return $this->failed();
        }

        // An invited account that has not been activated must not sign in, but it gets the same generic
        // answer as a wrong password so the form cannot be used to find out who has a pending invite.
        if ($user->status === UserStatus::Invited) {
            return $this->failed();
        }

        if (Feature::for(tenant())->active(VerifyLoginWithIdp::class)
            && ! $this->idpAccessVerification->userHasAccess($user->oidc_sub, $user->email)) {
            return back()->withErrors(['email' => __('auth.access_denied')])->onlyInput('email');
        }

        $remember = $request->boolean('remember');

        // The attempts are released only once the code is accepted, so a known password cannot buy endless code guesses.
        if ($user->hasMfaEnabled()) {
            $request->session()->regenerate();
            $this->mfaChallenge->start($request, 'web', $user->id, $remember);

            return redirect()->route('mfa.challenge');
        }

        $this->loginAttemptLimiter->clear($scope, $credentials['email']);

        return $this->signInCompleter->tenant($request, $user, $remember);
    }

    /** "Sign out": ends this workspace's session only. */
    public function logout(Request $request): RedirectResponse
    {
        $viaSso = IdpSignIn::isIdpSignIn($request);

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // The sign-in page then offers to end the single sign-on session too.
        return redirect()->route('login')->with(IdpEndSession::SIGNED_OUT_OF_APP_ONLY, $viaSso);
    }

    /**
     * "Sign out of all apps": ends this workspace's session, then the single sign-on one, which signs the person out
     * of every app they use (see IdpEndSession).
     *
     * @param Request $request
     */
    public function logoutEverywhere(Request $request): RedirectResponse
    {
        $idToken = $request->session()->get(IdpEndSession::SESSION_KEY);

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->away(IdpEndSession::url(is_string($idToken) ? $idToken : null, route('login')));
    }

    private function failed(): RedirectResponse
    {
        return back()->withErrors(['email' => __('auth.failed')])->onlyInput('email');
    }
}
