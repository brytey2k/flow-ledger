<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why a single sign-on sign-in could not be completed. Only the code travels in the redirect (`?sso_error=`); the
 * sign-in page maps it back to a fixed, translated message, so a crafted link can never make the real sign-in page
 * print an attacker's text.
 */
enum SsoError: string
{
    case MissingParameters = 'missing_parameters';
    case InvalidState = 'invalid_state';
    case UnverifiedAttempt = 'unverified_attempt';
    case MissingVerifier = 'missing_verifier';
    case TokenExchangeFailed = 'token_exchange_failed';
    case IdentityValidationFailed = 'identity_validation_failed';
    case UserInfoFailed = 'userinfo_failed';
    case EmailUnverified = 'email_unverified';
    case NotAuthorised = 'not_authorised';
    case NoProductAccess = 'no_product_access';
    case UnknownOrganization = 'unknown_organization';
    case NoDomain = 'no_domain';
    case SecondStepNotCompleted = 'second_step_not_completed';

    public function message(): string
    {
        return __('sso.errors.' . $this->value);
    }

    /** The fixed message for a `?sso_error=` code, or null when the code is absent or unknown. */
    public static function messageFor(mixed $code): string|null
    {
        return is_string($code) ? self::tryFrom($code)?->message() : null;
    }
}
