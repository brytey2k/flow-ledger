<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A 4-digit PIN that isn't one of the first few anyone would guess: one digit repeated, or digits in order. */
class UssdPin implements ValidationRule
{
    private const string ASCENDING = '01234567890';

    private const string DESCENDING = '09876543210';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/^\d{4}$/D', $value) !== 1) {
            $fail('ussd.validation.four_digits')->translate();

            return;
        }

        if (count(array_unique(str_split($value))) === 1 || str_contains(self::ASCENDING, $value) || str_contains(self::DESCENDING, $value)) {
            $fail('ussd.validation.too_easy')->translate();
        }
    }
}
