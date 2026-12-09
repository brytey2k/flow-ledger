<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Auth;

use Spatie\LaravelData\Data;

/**
 * The props of Auth/Landlord/Login.
 */
final class LandlordLoginProps extends Data
{
    /**
     * @param string $ssoUrl the single sign-on start, coming back to this page
     * @param list<string> $errorMessages every validation message of the last attempt, for the summary above the form
     * @param string|null $ssoError the fixed message for a known `sso_error` code in the link (App\Enums\SsoError)
     * @param string|null $ssoSignOutUrl where to end the single sign-on session too, after a plain sign-out of one
     */
    public function __construct(
        public string $ssoUrl,
        public array $errorMessages,
        public string|null $ssoError,
        public string|null $ssoSignOutUrl,
    ) {}
}
