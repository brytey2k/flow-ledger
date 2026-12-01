<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tenant\User;
use App\Notifications\AccountLockedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Records an account being locked by LoginAttemptLimiter, whether by wrong passwords or wrong two-step codes. A
 * workspace account's lockout goes to the activity log and the owner is emailed; a sys-admin's goes to the
 * application log.
 */
class AccountLockoutReporter
{
    public function tenant(string $email, Request $request): void
    {
        $user = User::query()->where('email', $email)->first();

        activity()
            ->causedBy($user)
            ->event('auth.locked_out')
            ->withProperties(['email' => $email, 'ip' => $request->ip(), 'user_agent' => $request->userAgent()])
            ->log('Account locked after repeated failed sign-in attempts');

        $user?->notify(new AccountLockedNotification());
    }

    public function landlord(string $email, Request $request): void
    {
        Log::warning('Landlord account locked after repeated failed sign-in attempts', [
            'email' => $email,
            'ip' => $request->ip(),
        ]);
    }
}
