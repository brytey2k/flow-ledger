<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Auth;

use App\Data\Auth\IdTokenIdentity;
use App\Data\Auth\SsoUserClaimsDto;
use App\Enums\SsoError;
use App\Exceptions\LandlordAccessDeniedException;
use App\Exceptions\UnverifiedEmailException;
use App\Http\Controllers\Controller;
use App\Models\Domain;
use App\Models\Tenant;
use App\Services\SsoClientService;
use App\Services\SsoUserProvisioningService;
use App\Support\Auth\IdpSignIn;
use App\Support\SsoBinding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class SsoController extends Controller
{
    public function __construct(
        private readonly SsoClientService $ssoClient,
        private readonly SsoUserProvisioningService $provisioner,
    ) {}

    /**
     * Step 1 — Generate PKCE + state, then redirect the user to the IDP.
     * Runs on the central domain; no tenant context required.
     *
     * `step_up=1` (see IdpSignIn::stepUp()) asks the IdP for a two-step code on a sign-in that had none.
     *
     * @param Request $request
     */
    public function redirect(Request $request): RedirectResponse
    {
        $pkce = $this->ssoClient->generatePkce();
        $state = $this->ssoClient->generateState();
        $stepUp = $request->boolean('step_up');

        Cache::put("sso_pkce:{$state}", $pkce['verifier'], now()->addMinutes(5));

        if ($stepUp) {
            Cache::put("sso_step_up:{$state}", true, now()->addMinutes(5));
        }

        $returnTo = (string) $request->query('return_to', '');
        if ($returnTo !== '' && $this->isAllowedReturnUrl($returnTo)) {
            Cache::put("sso_return:{$state}", $returnTo, now()->addMinutes(5));
        }

        // The hash of a secret the tenant domain keeps in a cookie. It is handed on with the one-time token so the
        // last step can tell that the browser finishing the sign-in is the one that began it.
        $bind = (string) $request->query('bind', '');
        if (SsoBinding::isValidHash($bind)) {
            Cache::put("sso_bind:{$state}", $bind, now()->addMinutes(5));
        }

        return redirect()->away(
            $this->ssoClient->buildAuthorizationUrl($state, $pkce['challenge'], $this->ssoClient->generateNonce($state), $stepUp),
        )->withCookie(cookie(
            name: 'sso_state',
            value: $state,
            minutes: 5,
            secure: parse_url(config()->string('sso.redirect_uri'), PHP_URL_SCHEME) === 'https',
            sameSite: 'lax',
        ));
    }

    /**
     * Step 2 — IDP returns here with ?code=&state= (or ?error=&state=)
     * Validates the callback, exchanges the code, and routes the user.
     *
     * @param Request $request
     */
    public function callback(Request $request): RedirectResponse
    {
        $state = (string) $request->query('state', '');
        $code = (string) $request->query('code', '');
        $idpError = (string) $request->query('error', '');

        if ($state === '' || ($code === '' && $idpError === '')) {
            return $this->failRedirect(SsoError::MissingParameters);
        }

        if (! $this->ssoClient->validateAndConsumeState($state)) {
            return $this->failRedirect(SsoError::InvalidState);
        }

        if ($request->cookie('sso_state') !== $state) {
            return $this->failRedirect(SsoError::UnverifiedAttempt);
        }

        $pulledReturn = Cache::pull("sso_return:{$state}");
        $returnTo = is_string($pulledReturn) ? $pulledReturn : '';

        $pulledBind = Cache::pull("sso_bind:{$state}");
        $bind = is_string($pulledBind) ? $pulledBind : null;

        $stepUp = Cache::pull("sso_step_up:{$state}") === true;

        // The IdP answered with an error instead of a code: the person cancelled, or (for a step-up) could not be
        // asked for their code.
        if ($code === '') {
            Cache::forget("sso_pkce:{$state}");
            Cache::forget("sso_nonce:{$state}");

            return $this->failRedirect($stepUp ? SsoError::SecondStepNotCompleted : SsoError::MissingParameters, $returnTo);
        }

        $pulled = Cache::pull("sso_pkce:{$state}");
        $verifier = is_string($pulled) ? $pulled : '';
        if ($verifier === '') {
            return $this->failRedirect(SsoError::MissingVerifier, $returnTo);
        }

        try {
            $tokens = $this->ssoClient->exchangeCodeForTokens($code, $verifier);
        } catch (RuntimeException $e) {
            Log::warning('SSO token exchange failed', ['error' => $e->getMessage()]);

            return $this->failRedirect(SsoError::TokenExchangeFailed, $returnTo);
        }

        // The ID token is mandatory (scope `openid`): it is the only signed record of who signed in and how.
        $idToken = $tokens['id_token'] ?? '';

        if ($idToken === '') {
            Log::warning('SSO token response carried no ID token');

            return $this->failRedirect(SsoError::IdentityValidationFailed, $returnTo);
        }

        try {
            $identity = $this->ssoClient->validateIdToken($idToken, $this->ssoClient->pullNonce($state) ?? '');
        } catch (RuntimeException $e) {
            Log::warning('SSO ID token validation failed', ['error' => $e->getMessage()]);

            return $this->failRedirect(SsoError::IdentityValidationFailed, $returnTo);
        }

        // A step-up that still came back without a second step is not sent round again: that could loop.
        if ($stepUp && ! $identity->usedSecondStep()) {
            return $this->failRedirect(SsoError::SecondStepNotCompleted, $returnTo);
        }

        try {
            $claims = $this->ssoClient->fetchUserInfo($tokens['access_token']);
        } catch (RuntimeException $e) {
            Log::warning('SSO userinfo fetch failed', ['error' => $e->getMessage()]);

            return $this->failRedirect(SsoError::UserInfoFailed, $returnTo);
        }

        if (! hash_equals($identity->sub, $claims->sub)) {
            Log::warning('SSO ID token subject does not match userinfo subject');

            return $this->failRedirect(SsoError::IdentityValidationFailed, $returnTo);
        }

        if ($claims->isLandlordUser()) {
            try {
                return $this->loginAsLandlord($request, $claims, $idToken, $identity);
            } catch (LandlordAccessDeniedException) {
                return $this->failRedirect(SsoError::NotAuthorised, $returnTo);
            } catch (UnverifiedEmailException) {
                return $this->failRedirect(SsoError::EmailUnverified, $returnTo);
            }
        }

        if (! $claims->hasProductAccess(config()->string('sso.product_slug'))) {
            return $this->failRedirect(SsoError::NoProductAccess, $returnTo);
        }

        return $this->routeToTenant($claims, $bind, $idToken, $identity, $returnTo);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function loginAsLandlord(Request $request, SsoUserClaimsDto $claims, string $idToken, IdTokenIdentity $identity): RedirectResponse
    {
        $user = $this->provisioner->findLandlordUser($claims);

        Auth::guard('landlord')->login($user);
        $request->session()->regenerate();

        IdpSignIn::remember($request->session(), $identity, $idToken);

        // Back to the page a step-up started from (IdpSignIn::stepUp()), else the console.
        return redirect()->intended(route('landlord.tenants.index'));
    }

    private function routeToTenant(SsoUserClaimsDto $claims, string|null $bind, string $idToken, IdTokenIdentity $identity, string $returnTo): RedirectResponse
    {
        $tenant = Tenant::where('idp_tenant_id', $claims->tenant_id)->first();

        if ($tenant === null) {
            return $this->failRedirect(SsoError::UnknownOrganization, $returnTo);
        }

        $domain = $tenant->domains()->exists() ? $tenant->primary_domain_hostname : null;

        if ($domain === null) {
            return $this->failRedirect(SsoError::NoDomain, $returnTo);
        }

        $loginToken = Str::random(64);
        // Explicit store name bypasses Stancl's tenant cache tagging, since this
        // token is written on the central domain but read on a tenant subdomain
        // where InitializeTenancyByDomain has already tagged the Cache facade.
        // The tenant id is baked into the key itself so the token can only ever
        // resolve against the tenant it was minted for.
        Cache::store(config()->string('cache.default'))->put("sso_login:{$tenant->id}:{$loginToken}", [
            ...$claims->toArray(),
            'bind' => $bind,
            'id_token' => $idToken,
            'amr' => $identity->amr,
            'auth_time' => $identity->authTime,
        ], now()->addSeconds(30));

        $port = request()->getPort();
        $portSuffix = in_array($port, [80, 443], true) ? '' : ":{$port}";
        $scheme = request()->isSecure() ? 'https' : 'http';

        // The one-time token is in the query string: keep it out of any Referer header.
        return redirect()->away("{$scheme}://{$domain}{$portSuffix}/auth/sso/finalize?token={$loginToken}")
            ->header('Referrer-Policy', 'no-referrer');
    }

    private function isAllowedReturnUrl(string $url): bool
    {
        // Browsers normalise backslashes to forward slashes before navigating,
        // but parse_url() does not — so "/\evil.com" parses as a safe host-less
        // path here while the browser actually follows it as "//evil.com".
        if (str_contains($url, '\\')) {
            return false;
        }

        // Control characters and whitespace are stripped by browsers before they navigate, so
        // "/\t/evil.com" would otherwise become "//evil.com".
        if (preg_match('/[\x00-\x20\x7f]/', $url) === 1) {
            return false;
        }

        $parsed = parse_url($url);

        if ($parsed === false) {
            return false;
        }

        if (empty($parsed['host'])) {
            // A host-less value is only safe as a same-origin path. A scheme with no host, such as
            // "http:evil.com", is resolved by browsers as a link to another site.
            return ! isset($parsed['scheme'])
                && str_starts_with($url, '/')
                && ! str_starts_with($url, '//');
        }

        if (! in_array($parsed['scheme'] ?? '', ['http', 'https'], true)) {
            return false;
        }

        $host = $parsed['host'];
        $centralHost = parse_url(config()->string('app.url'), PHP_URL_HOST) ?? '';

        if ($host === $centralHost || str_ends_with($host, '.' . $centralHost)) {
            return true;
        }

        return Domain::where('domain', $host)->exists();
    }

    private function failRedirect(SsoError $error, string $returnTo = ''): RedirectResponse
    {
        if ($returnTo !== '') {
            $separator = str_contains($returnTo, '?') ? '&' : '?';

            // Only the code travels: the sign-in page owns the wording (see SsoError).
            return redirect()->away($returnTo . $separator . 'sso_error=' . $error->value);
        }

        abort(403, $error->message());
    }
}
