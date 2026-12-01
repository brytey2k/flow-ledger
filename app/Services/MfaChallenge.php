<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Request;

/**
 * The step between a correct password and being signed in, for an account with two-step verification. Nothing is
 * signed in until the code checks out; the session only remembers who is mid sign-in, for how long, and how many
 * wrong codes they have entered. Ported from Steward.
 *
 * @phpstan-type Pending array{user_id: int, remember: bool, expires_at: int, attempts: int}
 */
class MfaChallenge
{
    private const string SESSION_KEY = 'mfa_challenge';

    /** @param  string  $guard  'landlord' or 'web' */
    public function start(Request $request, string $guard, int $userId, bool $remember): void
    {
        $request->session()->put(self::key($guard), [
            'user_id' => $userId,
            'remember' => $remember,
            'expires_at' => now()->addMinutes(config()->integer('mfa.challenge_ttl_minutes'))->getTimestamp(),
            'attempts' => 0,
        ]);
    }

    /** @return Pending|null The sign-in in progress, or null if there is none or it has expired */
    public function pending(Request $request, string $guard): array|null
    {
        $pending = $request->session()->get(self::key($guard));

        if (! is_array($pending) || ! is_int($pending['user_id'] ?? null) || ! is_int($pending['expires_at'] ?? null)) {
            return null;
        }

        if (now()->getTimestamp() > $pending['expires_at']) {
            $this->clear($request, $guard);

            return null;
        }

        return [
            'user_id' => $pending['user_id'],
            'remember' => (bool) ($pending['remember'] ?? false),
            'expires_at' => $pending['expires_at'],
            'attempts' => is_int($pending['attempts'] ?? null) ? $pending['attempts'] : 0,
        ];
    }

    /** Counts a wrong code. Returns false once the sign-in has used up its attempts (and has been cleared). */
    public function recordFailure(Request $request, string $guard): bool
    {
        $pending = $this->pending($request, $guard);
        if ($pending === null) {
            return false;
        }

        if (config()->integer('mfa.challenge_max_attempts') <= $pending['attempts'] + 1) {
            $this->clear($request, $guard);

            return false;
        }

        $request->session()->put(self::key($guard) . '.attempts', $pending['attempts'] + 1);

        return true;
    }

    public function clear(Request $request, string $guard): void
    {
        $request->session()->forget(self::key($guard));
    }

    private static function key(string $guard): string
    {
        return self::SESSION_KEY . '.' . $guard;
    }
}
