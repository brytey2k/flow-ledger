<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Http\Controllers\Controller;
use App\Support\Auth\IdpSignIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Stancl\Tenancy\Features\UserImpersonation;

class ImpersonationController extends Controller
{
    public function impersonate(Request $request, string $token): RedirectResponse
    {
        // Validate the token first: this route is reachable without signing in, and the flag exempts the
        // session from the tenant maintenance lock, so an invalid token must never set it.
        $response = UserImpersonation::makeResponse($token);
        $request->session()->put('impersonated', true);
        // The impersonated session is not the IdP's, whoever this browser signed in before.
        IdpSignIn::forget($request->session());

        return $response;
    }

    public function exit(Request $request): RedirectResponse
    {
        $request->session()->forget('impersonated');
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landlord.tenants.index');
    }
}
