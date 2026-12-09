<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Auth;

use Spatie\LaravelData\Data;

/**
 * The props of Auth/Tenant/SsoConfirm: who a forwarded single sign-on link would sign the person in as.
 */
final class SsoConfirmProps extends Data
{
    /**
     * @param string $token the one-time sign-in token, sent back to confirm
     * @param string $name
     * @param string $email
     */
    public function __construct(
        public string $token,
        public string $name,
        public string $email,
    ) {}
}
