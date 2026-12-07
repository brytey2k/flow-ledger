<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\Tenant\User;
use App\Services\MfaService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * For a workspace user who has lost both their authenticator app and their recovery codes when nobody in their
 * workspace can reset it for them (such as its only administrator) and no sys-admin can sign in to the console to do
 * it. Run on a server, so it needs shell access, the same as landlord:reset-mfa. They set two-step verification up
 * again at their next password sign-in, and are emailed that it was reset. The reset is written to the workspace's
 * activity log.
 */
#[Signature('tenant:reset-mfa {tenant : The workspace\'s tenant ID} {email : The user\'s email address}')]
#[Description('Turn off two-step verification for a workspace user, so they can set it up again')]
class ResetTenantUserMfa extends Command
{
    public function handle(MfaService $mfa): int
    {
        $tenantArgument = $this->argument('tenant');
        $tenantId = is_string($tenantArgument) ? trim($tenantArgument) : '';
        $tenant = Tenant::query()->find($tenantId);

        if (! $tenant instanceof Tenant) {
            $this->error("No workspace has the tenant ID [{$tenantId}].");

            return self::FAILURE;
        }

        $emailArgument = $this->argument('email');
        $email = mb_strtolower(trim(is_string($emailArgument) ? $emailArgument : ''));

        /** @var int $result */
        $result = $tenant->run(fn(): int => $this->reset($mfa, $tenantId, $email));

        return $result;
    }

    private function reset(MfaService $mfa, string $tenantId, string $email): int
    {
        $user = User::query()->whereRaw('lower(email) = ?', [$email])->first();

        if (! $user instanceof User) {
            $this->error("No user of [{$tenantId}] has the email address [{$email}].");

            return self::FAILURE;
        }

        if (! $user->hasMfaEnabled()) {
            $this->info("[{$user->email}] does not have two-step verification on; nothing to reset.");

            return self::SUCCESS;
        }

        if (! $this->confirm("Reset two-step verification for [{$user->email}] of [{$tenantId}]? Only do this once you have confirmed who is asking.", false)) {
            return self::FAILURE;
        }

        $mfa->disable($user, reset: true, resetVia: 'server');
        $this->info("Two-step verification was reset for [{$user->email}]. They have been emailed, and will set it up again when they next sign in.");

        return self::SUCCESS;
    }
}
