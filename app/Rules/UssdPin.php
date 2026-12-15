<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A 4-digit PIN that isn't one of the first few anyone would guess: one digit or pair repeated, digits in order, a line
 * down the keypad, or the end of their own phone number.
 */
class UssdPin implements ValidationRule
{
    private const string ASCENDING = '01234567890';

    private const string DESCENDING = '09876543210';

    private const array DOWN_THE_KEYPAD = ['2580', '0852'];

    public function __construct(private readonly string|null $phone) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/^\d{4}$/D', $value) !== 1) {
            $fail('ussd.validation.four_digits')->translate();

            return;
        }

        if ($this->isEasyToGuess($value)) {
            $fail('ussd.validation.too_easy')->translate();
        }
    }

    private function isEasyToGuess(string $pin): bool
    {
        return substr($pin, 0, 2) === substr($pin, 2)
            || str_contains(self::ASCENDING, $pin)
            || str_contains(self::DESCENDING, $pin)
            || in_array($pin, self::DOWN_THE_KEYPAD, true)
            || str_ends_with((string) $this->phone, $pin);
    }
}
