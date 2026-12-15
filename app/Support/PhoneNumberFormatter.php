<?php

declare(strict_types=1);

namespace App\Support;

class PhoneNumberFormatter
{
    private const GHANA_NUMBER = '/^\+233[1-9]\d{8}$/D';

    /** @var array<string, string> */
    private const DIAL_CODES = [
        'GH' => '+233',
        'NG' => '+234',
        'KE' => '+254',
        'ZA' => '+27',
        'CI' => '+225',
        'GN' => '+224',
        'SN' => '+221',
        'CM' => '+237',
        'TZ' => '+255',
        'UG' => '+256',
        'ET' => '+251',
        'EG' => '+20',
        'US' => '+1',
        'CA' => '+1',
        'GB' => '+44',
        'DE' => '+49',
        'FR' => '+33',
        'IT' => '+39',
        'NL' => '+31',
    ];

    /** @return array<string, string> */
    public static function dialCodeMap(): array
    {
        return self::DIAL_CODES;
    }

    /**
     * The number to store for a country and the local number typed beside it. A dial code typed into the number field is
     * recognised, and wins over the chosen country when it is another country's.
     *
     * @param string|null $countryCode
     * @param string|null $localNumber
     */
    public static function assemble(string|null $countryCode, string|null $localNumber): string|null
    {
        $typed = preg_replace('/[^\d+]+/', '', (string) $localNumber) ?? '';
        $digits = preg_replace('/\D+/', '', $typed) ?? '';

        if ($digits === '') {
            return null;
        }

        if (preg_match('/^\+[1-9]/', $typed) === 1) {
            return self::withoutGhanaTrunkZero('+' . $digits);
        }

        $dialCode = self::DIAL_CODES[mb_strtoupper(trim((string) $countryCode))] ?? null;
        $strippedDigits = ltrim($digits, '0');

        if ($strippedDigits !== '') {
            $digits = $strippedDigits;
        }

        if ($dialCode === null) {
            return $digits;
        }

        if (str_starts_with($typed, '00' . ltrim($dialCode, '+'))) {
            return self::withoutGhanaTrunkZero('+' . $digits);
        }

        $phone = $dialCode . $digits;

        return self::withoutRepeatedDialCode($phone) ?? $phone;
    }

    /** Whether a stored number is a complete Ghana number. */
    public static function isGhanaNumber(string $phone): bool
    {
        return preg_match(self::GHANA_NUMBER, $phone) === 1;
    }

    /**
     * Whether a stored number is complete: + and the country code, with nine digits after Ghana's, or a length that is
     * possible for another country's.
     *
     * @param string $phone
     */
    public static function isValid(string $phone): bool
    {
        return str_starts_with($phone, self::DIAL_CODES['GH'])
            ? self::isGhanaNumber($phone)
            : preg_match('/^\+[1-9]\d{7,14}$/D', $phone) === 1;
    }

    /**
     * The number meant by one whose dial code was stored twice (+233233244123456), or null if it wasn't. Only three-digit
     * dial codes can be told apart safely: a German number, say, can really start +4949.
     *
     * @param string $phone
     */
    public static function withoutRepeatedDialCode(string $phone): string|null
    {
        foreach (self::DIAL_CODES as $dialCode) {
            $dialDigits = ltrim($dialCode, '+');

            if (strlen($dialDigits) === 3 && preg_match("/^\\+{$dialDigits}{$dialDigits}(\d{8,})$/D", $phone, $matches) === 1) {
                $fixed = self::withoutGhanaTrunkZero($dialCode . $matches[1]);

                return self::isValid($fixed) ? $fixed : null;
            }
        }

        return null;
    }

    /**
     * @param string|null $phone
     *
     * @return array{0: string, 1: string}
     */
    public static function split(string|null $phone): array
    {
        $raw = trim((string) $phone);

        if ($raw === '') {
            return ['GH', ''];
        }

        $normalized = preg_replace('/[^\d+]/', '', $raw) ?? $raw;
        $numberPart = preg_replace('/\D+/', '', $raw) ?? '';

        if ($normalized !== '' && str_starts_with($normalized, '+')) {
            $dialCodes = self::DIAL_CODES;

            uasort($dialCodes, static fn(string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));

            foreach ($dialCodes as $country => $dialCode) {
                if (str_starts_with($normalized, $dialCode)) {
                    $local = substr($normalized, mb_strlen($dialCode));
                    $localDigits = preg_replace('/\D+/', '', $local) ?? '';

                    return [$country, $localDigits];
                }
            }
        }

        return ['GH', $numberPart];
    }

    /** Drops the 0 people keep after Ghana's dial code, as in +233 (0)24 412 3456. */
    private static function withoutGhanaTrunkZero(string $phone): string
    {
        return preg_replace('/^\+2330+/', self::DIAL_CODES['GH'], $phone) ?? $phone;
    }
}
