<?php

declare(strict_types=1);

namespace App\Enums;

/** What is wrong with a staff member's stored phone number. */
enum PhoneNumberProblem: string
{
    case RepeatedDialCode = 'repeated_dial_code';
    case NoCountryCode = 'no_country_code';
    case Formatting = 'formatting';
    case Invalid = 'invalid';
    case Shared = 'shared';

    public function label(): string
    {
        return __("landlord.phone_numbers.problems.{$this->value}");
    }

    /** Whether the suggested number is certain enough for its row to start ticked. */
    public function hasCertainFix(): bool
    {
        return $this === self::RepeatedDialCode || $this === self::Formatting;
    }
}
