<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Landlord\User;
use App\Support\Auth\IdpSignIn;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every sys-admin must use two-step verification (mfa.landlord_required), from whoever checked their password, never
 * both:
 *
 * - signed in with a password here: they use Flow Ledger's own two-step verification, and one who has not set it up
 *   can only set it up, or sign out, until they have;
 * - signed in through the IdP: the IdP's sign-in must have included a code. If it did not, they are sent back to the
 *   IdP to enter one (IdpSignIn::stepUp()); Flow Ledger never asks for its own.
 */
class RequireLandlordMfa
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('landlord');

        if (! $user instanceof User || ! config()->boolean('mfa.landlord_required')
            || $request->routeIs('landlord.mfa.*', 'landlord.logout', 'landlord.logout.everywhere', 'landlord.session.keep-alive')) {
            return $next($request);
        }

        if (IdpSignIn::isIdpSignIn($request)) {
            return IdpSignIn::usedSecondStep($request)
                ? $next($request)
                : IdpSignIn::stepUp($request, 'landlord', route('sso.redirect', ['step_up' => 1, 'return_to' => route('landlord.login')]));
        }

        if (! $user->hasMfaEnabled()) {
            return redirect()->route('landlord.mfa.show')->with('info', __('two_step.required_setup_landlord'));
        }

        return $next($request);
    }
}
