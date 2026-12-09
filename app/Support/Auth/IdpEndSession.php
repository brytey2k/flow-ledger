<?php

declare(strict_types=1);

namespace App\Support\Auth;

use Illuminate\Http\Request;

/**
 * Builds the IdP's RP-initiated logout URL (OIDC RP-Initiated Logout 1.0): "Sign out of all apps". The IdP ends its
 * own sign-in and signs the person out of every app. A plain "Sign out" ends only this app and never comes here.
 */
final class IdpEndSession
{
    public const string SESSION_KEY = 'sso_id_token';

    /** Flashed after a plain "Sign out" of a single sign-on session: the sign-in page says the IdP sign-in remains. */
    public const string SIGNED_OUT_OF_APP_ONLY = 'signed_out_of_app_only';

    public static function url(string|null $idToken, string|null $postLogoutRedirectUri = null): string
    {
        $base = rtrim(config()->string('sso.idp_url'), '/') . '/connect/end-session';

        if ($idToken === null || $idToken === '') {
            return $base;
        }

        $params = ['id_token_hint' => $idToken];

        if ($postLogoutRedirectUri !== null && $postLogoutRedirectUri !== '' && config()->boolean('sso.post_logout_redirect', true)) {
            $params['post_logout_redirect_uri'] = $postLogoutRedirectUri;
        }

        return $base . '?' . http_build_query($params);
    }

    /**
     * Where the sign-in page offers to end the single sign-on session too, right after a plain "Sign out" of one;
     * null otherwise.
     *
     * @param Request $request
     */
    public static function signOutReminderUrl(Request $request): string|null
    {
        return $request->hasSession() && $request->session()->get(self::SIGNED_OUT_OF_APP_ONLY) ? self::url(null) : null;
    }
}
