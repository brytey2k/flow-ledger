<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** IP addresses and ranges, IPv4 or IPv6, separated by new lines, spaces or commas. Refuses a range of every address. */
class IpAddressList implements ValidationRule
{
    /** @return list<string> */
    public static function parse(string $text): array
    {
        return array_values(array_unique(preg_split('/[\s,]+/', $text, flags: PREG_SPLIT_NO_EMPTY) ?: []));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach (self::parse(is_string($value) ? $value : '') as $entry) {
            if (! $this->isAddressOrRange($entry)) {
                $fail(__('ussd.codes.bad_ip', ['address' => $entry]));

                return;
            }
        }
    }

    private function isAddressOrRange(string $entry): bool
    {
        $parts = explode('/', $entry, 2);
        $address = $parts[0];
        $prefix = $parts[1] ?? null;

        if (filter_var($address, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        $longest = str_contains($address, ':') ? 128 : 32;

        return $prefix === null || (preg_match('/^[1-9]\d{0,2}$/D', $prefix) === 1 && (int) $prefix <= $longest);
    }
}
