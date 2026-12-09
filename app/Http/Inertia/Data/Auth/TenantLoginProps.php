<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Auth;

use Spatie\LaravelData\Data;

/**
 * The props of Auth/Tenant/Login.
 */
final class TenantLoginProps extends Data
{
    /**
     * @param bool $localAuthEnabled whether the workspace signs in with a password here (the LocalAuth feature)
     * @param bool $identityDelegated whether passwords live with the identity provider: no "forgot password" link then
     * @param bool $ssoEnabled whether single sign-on is set up for the platform
     * @param list<string> $errorMessages every validation message of the last attempt, for the summary above the form
     * @param string|null $ssoError the fixed message for a known `sso_error` code in the link (App\Enums\SsoError)
     * @param string|null $ssoSignOutUrl where to end the single sign-on session too, after a plain sign-out of one
     */
    public function __construct(
        public bool $localAuthEnabled,
        public bool $identityDelegated,
        public bool $ssoEnabled,
        public array $errorMessages,
        public string|null $ssoError,
        public string|null $ssoSignOutUrl,
    ) {}
}
