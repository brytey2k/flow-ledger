<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Landlord\Auth;

use App\Enums\SsoError;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Auth\LandlordLoginProps;
use App\Http\Inertia\SessionErrors;
use App\Models\Landlord\User;
use App\Services\AccountLockoutReporter;
use App\Services\LoginAttemptLimiter;
use App\Services\MfaChallenge;
use App\Services\SignInCompleter;
use App\Support\Auth\IdpEndSession;
use App\Support\Auth\IdpSignIn;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class LoginController extends Controller
{
    public function __construct(
        private readonly LoginAttemptLimiter $loginAttemptLimiter,
        private readonly AccountLockoutReporter $lockoutReporter,
        private readonly MfaChallenge $mfaChallenge,
        private readonly SignInCompleter $signInCompleter,
    ) {}

    public function create(Request $request): Response
    {
        // Pages seen before signing out or timing out can't be read again with the Back button.
        Inertia::clearHistory();

        return Inertia::render('Auth/Landlord/Login', new LandlordLoginProps(
            ssoUrl: route('sso.redirect', ['return_to' => route('landlord.login')]),
            errorMessages: SessionErrors::for('*'),
            // Only a known code is shown, as its fixed message: free text in the link is ignored.
            ssoError: SsoError::messageFor($request->query('sso_error')),
            ssoSignOutUrl: IdpEndSession::signOutReminderUrl($request),
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var array{email: string, password: string} $credentials */
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $attempts = $this->loginAttemptLimiter->reserve('landlord', $credentials['email']);

        if ($this->loginAttemptLimiter->isOverLimit($attempts)) {
            return back()->withErrors([
                'email' => __('auth.account_locked', ['minutes' => $this->loginAttemptLimiter->minutesUntilUnlocked('landlord', $credentials['email'])]),
            ])->onlyInput('email');
        }

        // Check the password without signing in: with two-step verification on, the code page signs in instead.
        $guard = Auth::guard('landlord');
        if (! $guard instanceof SessionGuard) {
            throw new LogicException('The landlord guard must be a session guard.');
        }
        $user = $guard->validate($credentials) ? $guard->getLastAttempted() : null;

        if (! $user instanceof User) {
            if ($this->loginAttemptLimiter->isFinalAttempt($attempts)) {
                $this->lockoutReporter->landlord($credentials['email'], $request);
            }

            return back()->withErrors(['email' => __('auth.failed')])->onlyInput('email');
        }

        $remember = $request->boolean('remember');

        // The attempts are released only once the code is accepted, so a known password cannot buy endless code guesses.
        if ($user->hasMfaEnabled()) {
            $request->session()->regenerate();
            $this->mfaChallenge->start($request, 'landlord', $user->id, $remember);

            return redirect()->route('landlord.mfa.challenge');
        }

        $this->loginAttemptLimiter->clear('landlord', $credentials['email']);

        return $this->signInCompleter->landlord($request, $user, $remember);
    }

    /** "Sign out": ends the console session only. */
    public function logout(Request $request): RedirectResponse
    {
        $viaSso = IdpSignIn::isIdpSignIn($request);

        Auth::guard('landlord')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landlord.login')->with(IdpEndSession::SIGNED_OUT_OF_APP_ONLY, $viaSso);
    }

    /** "Sign out of all apps": ends the console session, then the single sign-on one. */
    public function logoutEverywhere(Request $request): RedirectResponse
    {
        $idToken = $request->session()->get(IdpEndSession::SESSION_KEY);

        Auth::guard('landlord')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->away(IdpEndSession::url(is_string($idToken) ? $idToken : null, route('landlord.login')));
    }
}
