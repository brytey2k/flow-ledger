<?php

declare(strict_types=1);

namespace App\Support;

use SensitiveParameter;

/**
 * The HMAC-SHA256 signature Flow Ledger shares with Eazi billing, over "{timestamp}.{content}". Billing signs its
 * pushes and its answers over the body; Flow Ledger signs its calls over "{METHOD} {path and query}\n{body}", so a
 * signature for one path can't be reused for another. A timestamp too far from now is refused, so a captured request
 * can't be replayed.
 */
final class BillingSignature
{
    public const string SIGNATURE_HEADER = 'X-Billing-Signature';

    public const string TIMESTAMP_HEADER = 'X-Billing-Timestamp';

    public const string DELIVERY_HEADER = 'X-Billing-Delivery-Id';

    public static function sign(string $content, #[SensitiveParameter] string $secret, int $timestamp): string
    {
        return hash_hmac('sha256', $timestamp . '.' . $content, $secret);
    }

    public static function verify(string $content, #[SensitiveParameter] string $secret, string|null $timestamp, string|null $signature): bool
    {
        if ($secret === '' || $timestamp === null || $signature === null || preg_match('/^\d{1,12}$/D', $timestamp) !== 1) {
            return false;
        }

        if (abs(now()->getTimestamp() - (int) $timestamp) > config()->integer('billing.signature_tolerance_seconds')) {
            return false;
        }

        return hash_equals(self::sign($content, $secret, (int) $timestamp), strtolower($signature));
    }

    /** What Flow Ledger signs for a call to billing. */
    public static function requestContent(string $method, string $pathAndQuery, string $body): string
    {
        return strtoupper($method) . ' ' . $pathAndQuery . "\n" . $body;
    }
}
