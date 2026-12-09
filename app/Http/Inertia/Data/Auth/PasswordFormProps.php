<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Auth;

use App\Http\Inertia\SessionErrors;
use Spatie\LaravelData\Data;

/**
 * The props of the password pages without data of their own: Auth/Tenant/ForgotPassword and
 * Auth/Tenant/ChangePassword.
 */
final class PasswordFormProps extends Data
{
    /**
     * @param list<string> $errorMessages every validation message of the last attempt, for the summary above the form
     */
    public function __construct(
        public array $errorMessages,
    ) {}

    public static function fromSession(): self
    {
        return new self(errorMessages: SessionErrors::for('*'));
    }
}
