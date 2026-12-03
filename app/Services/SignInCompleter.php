<?php

declare(strict_types=1);

namespace App\Services;

use App\Interfaces\SessionInvalidatorInterface;
use App\Models\Landlord\User as LandlordUser;
use App\Models\Tenant\User as TenantUser;
use App\Support\Auth\IdpSignIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The last step of every password sign-in, whether it ends at the password form, the two-step code page or a password
 * reset: sign in, start a fresh session and go where the person was heading.
 */
class SignInCompleter
{
    public function __construct(private readonly SessionInvalidatorInterface $sessionInvalidator) {}

    public function tenant(Request $request, TenantUser $user, bool $remember): RedirectResponse
    {
        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();
        IdpSignIn::forget($request->session());

        // Clears a "force sign-out" left by a sys-admin or a sign-out from the mobile app, which would otherwise sign
        // this new session straight out again.
        $this->sessionInvalidator->track($user->id, $request->session()->getId());

        return redirect()->intended(route('dashboard'));
    }

    public function landlord(Request $request, LandlordUser $user, bool $remember): RedirectResponse
    {
        Auth::guard('landlord')->login($user, $remember);
        $request->session()->regenerate();
        IdpSignIn::forget($request->session());

        return redirect()->intended(route('landlord.tenants.index'));
    }
}
