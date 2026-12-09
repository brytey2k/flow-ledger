<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Auth;

use Spatie\LaravelData\Data;

/**
 * The props of Auth/Tenant/ResetPassword.
 */
final class ResetPasswordProps extends Data
{
    /**
     * @param string $token the reset token from the emailed link
     * @param string $email the address from the emailed link, to fill the field with
     * @param list<string> $errorMessages every validation message of the last attempt, for the summary above the form
     */
    public function __construct(
        public string $token,
        public string $email,
        public array $errorMessages,
    ) {}
}
