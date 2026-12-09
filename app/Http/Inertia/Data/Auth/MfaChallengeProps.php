<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Auth;

use Spatie\LaravelData\Data;

/**
 * The props of the code step of a password sign-in: Auth/Tenant/MfaChallenge and Auth/Landlord/MfaChallenge.
 */
final class MfaChallengeProps extends Data
{
    /**
     * @param string|null $recoveryCode the recovery code the last attempt used: the form opens in recovery code mode
     */
    public function __construct(
        public string|null $recoveryCode,
    ) {}
}
