<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Features\LocalAuth;
use App\Models\Tenant\User;
use App\Services\SettingsService;
use App\Support\Auth\IdpSignIn;
use Closure;
use Illuminate\Http\Request;
use Laravel\Pennant\Feature;
use Symfony\Component\HttpFoundation\Response;

/**
 * A workspace that requires two-step verification gets it from whoever checked the person's password, never both:
 *
 * - signed in with a password here: someone who has not set it up does so before anything else;
 * - signed in through the IdP (always, where the workspace has password sign-in turned off): the IdP's sign-in must
 *   have included a code. If it did not, the person is sent back to the IdP to enter one (IdpSignIn::stepUp());
 *   Flow Ledger never asks for its own.
 *
 * Not applied while a sys-admin impersonates someone: they must never set up a phone on, or be asked for the code
 * of, someone else's account.
 */
class RequireTenantMfa
{
    public function __construct(private readonly SettingsService $settings) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $this->applies($request)) {
            return $next($request);
        }

        if (IdpSignIn::isIdpSignIn($request) || ! Feature::for(tenant())->active(LocalAuth::class)) {
            // The workspace's own SSO start binds the new sign-in to this browser, so it finishes without asking
            // the person to confirm who they are.
            return IdpSignIn::usedSecondStep($request)
                ? $next($request)
                : IdpSignIn::stepUp($request, 'web', route('sso.start', ['step_up' => 1]));
        }

        if (! $user->hasMfaEnabled()) {
            return redirect()->route('mfa.show')->with('info', __('two_step.required_setup_workspace'));
        }

        return $next($request);
    }

    private function applies(Request $request): bool
    {
        return ! $request->routeIs('mfa.*', 'logout', 'logout.everywhere', 'exit-impersonation', 'session.keep-alive')
            && ! $request->session()->get('impersonated', false)
            && $this->settings->requiresTwoStep();
    }
}
