<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Landlord\User;
use App\Services\MfaService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * For a sys-admin who has lost both their authenticator app and their recovery codes. Run on a server, so it needs
 * shell access, not just a sys-admin account. They set two-step verification up again at their next password
 * sign-in, and are emailed that it was reset. The reset is written to the application log.
 */
#[Signature('landlord:reset-mfa {email : The sys-admin\'s email address}')]
#[Description('Turn off two-step verification for a sys-admin, so they can set it up again')]
class ResetLandlordMfa extends Command
{
    public function handle(MfaService $mfa): int
    {
        $argument = $this->argument('email');
        $email = mb_strtolower(trim(is_string($argument) ? $argument : ''));
        $user = User::query()->whereRaw('lower(email) = ?', [$email])->first();

        if (! $user instanceof User) {
            $this->error("No sys-admin has the email address [{$email}].");

            return self::FAILURE;
        }

        if (! $user->hasMfaEnabled()) {
            $this->info("[{$user->email}] does not have two-step verification on; nothing to reset.");

            return self::SUCCESS;
        }

        if (! $this->confirm("Reset two-step verification for [{$user->email}]? Only do this once you have confirmed who is asking.", false)) {
            return self::FAILURE;
        }

        $mfa->disable($user, reset: true);
        $this->info("Two-step verification was reset for [{$user->email}]. They have been emailed, and will set it up again when they next sign in.");

        return self::SUCCESS;
    }
}
