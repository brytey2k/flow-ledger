<?php

declare(strict_types=1);

namespace App\Support\Auth;

use App\Data\Auth\IdTokenIdentity;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * How the IdP signed this session in, and the two-step rule that follows from it: whoever checked the password
 * handles two-step verification. A sign-in the IdP made is never asked for a code here; where one is required and the
 * IdP's sign-in had none, the person is sent back to the IdP to enter it there (a step-up).
 */
final class IdpSignIn
{
    public const string SESSION_KEY = 'sso_sign_in';

    /**
     * Remembers the IdP's sign-in on this (already regenerated) session, and its ID token for "Sign out of all apps".
     *
     * @param Session $session
     * @param IdTokenIdentity $identity
     * @param string $idToken
     */
    public static function remember(Session $session, IdTokenIdentity $identity, string $idToken): void
    {
        $session->put(self::SESSION_KEY, ['amr' => $identity->amr, 'auth_time' => $identity->authTime]);
        $session->put(IdpEndSession::SESSION_KEY, $idToken);
    }

    /**
     * Forgets an IdP sign-in this session may still carry. Called whenever the session is signed in some other way:
     * regenerating a session keeps its data, so an earlier IdP sign-in in the same browser would otherwise make a
     * password sign-in count as the IdP's (skipping the two-step requirement) and sign out of the IdP with its token.
     *
     * @param Session $session
     */
    public static function forget(Session $session): void
    {
        $session->forget([self::SESSION_KEY, IdpEndSession::SESSION_KEY]);
    }

    /** Whether the IdP did this session's sign-in, rather than a password entered here. */
    public static function isIdpSignIn(Request $request): bool
    {
        return $request->session()->has(self::SESSION_KEY);
    }

    /** Whether the IdP's sign-in included a second step. A session from before this was recorded counts as none. */
    public static function usedSecondStep(Request $request): bool
    {
        $amr = $request->session()->get(self::SESSION_KEY . '.amr');

        return is_array($amr) && in_array(IdTokenIdentity::SECOND_STEP, $amr, true);
    }

    /**
     * Ends this session (not the IdP's) and signs in again through the IdP, asking it for a second step. The IdP
     * shows only its code prompt, as the person is still signed in there. They then come back to the page they were
     * on; a failed or cancelled step-up lands on the sign-in page with the reason.
     *
     * @param Request $request
     * @param string $guard
     * @param string $stepUpUrl Where the step-up starts: the workspace's own SSO start (which binds the sign-in to
     *                          this browser), or the central redirect for the sys-admin console
     */
    public static function stepUp(Request $request, string $guard, string $stepUpUrl): RedirectResponse
    {
        $intended = $request->isMethod('GET') ? $request->fullUrl() : null;

        Auth::guard($guard)->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($intended !== null) {
            redirect()->setIntendedUrl($intended);
        }

        return redirect()->to($stepUpUrl);
    }
}
