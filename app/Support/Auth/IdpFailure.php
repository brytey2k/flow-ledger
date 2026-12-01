<?php

declare(strict_types=1);

namespace App\Support\Auth;

use Illuminate\Http\Client\Response;

/**
 * Describes a failed IdP HTTP call without echoing its raw body: exception messages end up in logs and Sentry,
 * and an IdP error page can carry client ids, hints about secrets or user data. Only the status code and the
 * standard OAuth `error` code (a short token such as `invalid_grant`) are kept.
 */
final class IdpFailure
{
    public static function describe(Response $response): string
    {
        $error = $response->json('error');
        $code = is_string($error) && preg_match('/^[A-Za-z0-9_.\- ]{1,64}$/', $error) === 1 ? $error : null;

        return 'HTTP ' . $response->status() . ($code !== null ? " ({$code})" : '');
    }
}
