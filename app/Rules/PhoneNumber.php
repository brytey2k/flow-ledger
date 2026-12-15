<?php

declare(strict_types=1);

namespace App\Rules;

use App\Support\PhoneNumberFormatter;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class PhoneNumber implements ValidationRule
{
    /** @param Closure(string, ?string=): PotentiallyTranslatedString $fail */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! PhoneNumberFormatter::isValid($value)) {
            $fail(__('validation.phone_number'));
        }
    }
}
