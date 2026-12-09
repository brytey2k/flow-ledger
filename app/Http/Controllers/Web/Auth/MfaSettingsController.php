<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Auth;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Auth\MfaRecoveryCodesProps;
use App\Http\Inertia\Data\Auth\MfaSettingsProps;
use App\Http\Inertia\Data\Auth\MfaSetupData;
use App\Http\Requests\Auth\MfaCodeRequest;
use App\Models\Landlord\User as LandlordUser;
use App\Models\Tenant\User as TenantUser;
use App\Services\MfaService;
use App\Support\Auth\IdpSignIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The signed-in person's own two-step verification: set it up with an authenticator app, see how many recovery codes
 * are left, make new ones, or turn it off. Shared by the sys-admin console and workspaces. Making new codes and
 * turning it off need a current code, so an unattended signed-in browser cannot quietly weaken the account.
 *
 * Someone who signed in through single sign-on uses that account's two-step verification instead: the page says so,
 * and the changes here are refused, as they would never be asked for.
 */
abstract class MfaSettingsController extends Controller
{
    /** Session key the new recovery codes are flashed under, to be shown once. */
    public const string CODES_KEY = 'mfa_new_recovery_codes';

    public function __construct(protected readonly MfaService $mfa) {}

    abstract protected function user(Request $request): LandlordUser|TenantUser;

    /** The route-name prefix: `landlord.mfa` or `mfa`. */
    abstract protected function routes(): string;

    /** The Inertia page that sets two-step verification up or manages it. */
    abstract protected function settingsPage(): string;

    /** The Inertia page showing new recovery codes. */
    abstract protected function codesPage(): string;

    /** Whether this person may turn two-step verification off (it is not required of them). */
    abstract protected function mayDisable(LandlordUser|TenantUser $user): bool;

    /** Where to go once it is on, for someone who was sent here because it is required. */
    abstract protected function home(): string;

    public function show(Request $request): Response
    {
        $this->refuseWhileImpersonating($request);
        $user = $this->user($request);

        if (IdpSignIn::isIdpSignIn($request)) {
            $idpUrl = config('sso.idp_url');

            return Inertia::render($this->settingsPage(), new MfaSettingsProps(
                managedExternally: true,
                idpUrl: is_string($idpUrl) && $idpUrl !== '' ? $idpUrl : null,
                enabled: $user->hasMfaEnabled(),
                setup: null,
                remainingRecoveryCodes: null,
                mayDisable: false,
            ));
        }

        if ($user->hasMfaEnabled()) {
            return Inertia::render($this->settingsPage(), new MfaSettingsProps(
                managedExternally: false,
                idpUrl: null,
                enabled: true,
                setup: null,
                remainingRecoveryCodes: $this->mfa->remainingRecoveryCodes($user),
                mayDisable: $this->mayDisable($user),
            ));
        }

        return Inertia::render($this->settingsPage(), new MfaSettingsProps(
            managedExternally: false,
            idpUrl: null,
            enabled: false,
            setup: MfaSetupData::fromEnrolment($this->mfa->beginEnrolment($user)),
            remainingRecoveryCodes: null,
            mayDisable: $this->mayDisable($user),
        ));
    }

    public function confirm(MfaCodeRequest $request): RedirectResponse
    {
        $this->refuseWhileImpersonating($request);
        $this->refuseForSingleSignOn($request);
        $codes = $this->mfa->confirmEnrolment($this->user($request), $request->code());

        if ($codes === null) {
            return back()->withErrors(['code' => __('two_step.wrong_setup_code')]);
        }

        return redirect()->route($this->routes() . '.recovery-codes')->with(self::CODES_KEY, $codes);
    }

    public function regenerate(MfaCodeRequest $request): RedirectResponse
    {
        $this->refuseWhileImpersonating($request);
        $this->refuseForSingleSignOn($request);
        $user = $this->user($request);
        $this->requireCurrentCode($request, $user);

        return redirect()->route($this->routes() . '.recovery-codes')->with(self::CODES_KEY, $this->mfa->regenerateRecoveryCodes($user));
    }

    /** The new recovery codes, shown once, straight after they are made. */
    public function recoveryCodes(Request $request): RedirectResponse|Response
    {
        $this->refuseWhileImpersonating($request);
        $codes = $request->session()->get(self::CODES_KEY);

        if (! is_array($codes) || $codes === []) {
            return redirect()->route($this->routes() . '.show');
        }

        return Inertia::render($this->codesPage(), new MfaRecoveryCodesProps(
            codes: array_values(array_filter($codes, is_string(...))),
            homeUrl: $this->home(),
        ));
    }

    public function disable(MfaCodeRequest $request): RedirectResponse
    {
        $this->refuseWhileImpersonating($request);
        $this->refuseForSingleSignOn($request);
        $user = $this->user($request);
        abort_unless($this->mayDisable($user), 403, __('two_step.required_cannot_disable'));
        $this->requireCurrentCode($request, $user);

        $this->mfa->disable($user);

        return redirect()->route($this->routes() . '.show')->with('success', __('two_step.turned_off'));
    }

    /**
     * A sys-admin acting as a workspace user must never set up a phone on, or change the second step of, someone
     * else's account.
     *
     * @param Request $request
     */
    private function refuseWhileImpersonating(Request $request): void
    {
        abort_if((bool) $request->session()->get('impersonated', false), 403, __('two_step.not_while_impersonating'));
    }

    private function refuseForSingleSignOn(Request $request): void
    {
        abort_if(IdpSignIn::isIdpSignIn($request), 403, __('two_step.managed_externally'));
    }

    private function requireCurrentCode(MfaCodeRequest $request, LandlordUser|TenantUser $user): void
    {
        // A recovery code is accepted too: someone who lost their phone can then turn this off and set up the new one.
        if (! $this->mfa->verify($user, $request->code()) && ! $this->mfa->useRecoveryCode($user, $request->code())) {
            throw ValidationException::withMessages(['code' => __('two_step.wrong_code_short')]);
        }
    }
}
