<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Tenant\UserStatus;
use App\Interfaces\SessionInvalidatorInterface;
use App\Jobs\InviteUserToIamJob;
use App\Models\Tenant;
use App\Models\Tenant\User;
use App\Notifications\WelcomeNotification;
use Illuminate\Support\Facades\Password;
use LogicException;

class TenantUserAdminService
{
    public function __construct(
        private readonly SessionInvalidatorInterface $sessions,
        private readonly MfaService $mfa,
        private readonly PhoneAccountService $phoneAccounts,
    ) {}

    /** @return list<array{id: int, name: string, email: string, status: string, sso_linked: bool, is_oidc_user: bool, two_step: bool}> */
    public function list(Tenant $tenant, string $search = '', int $limit = 100): array
    {
        /** @var list<array{id: int, name: string, email: string, status: string, sso_linked: bool, is_oidc_user: bool, two_step: bool}> $users */
        $users = $tenant->run(fn(): array => User::query()
            ->when($search !== '', fn($query) => $query->where(fn($query) => $query
                ->where('email', 'ilike', "%{$search}%")
                ->orWhere('first_name', 'ilike', "%{$search}%")
                ->orWhere('last_name', 'ilike', "%{$search}%")))
            ->orderBy('first_name')
            ->limit($limit)
            ->get()
            ->map(fn(User $user): array => [
                'id' => $user->id,
                'name' => trim($user->first_name . ' ' . $user->last_name),
                'email' => $user->email,
                'status' => $user->status->value,
                'sso_linked' => $user->oidc_sub !== null,
                'is_oidc_user' => (bool) $user->is_oidc_user,
                'two_step' => $user->hasMfaEnabled(),
            ])
            ->all());

        return $users;
    }

    /** Also turns off USSD, which needs no web session: they set it up again once they can sign in. */
    public function forceLogout(Tenant $tenant, int $userId): void
    {
        $tenant->run(function () use ($userId): void {
            $user = User::findOrFail($userId);
            $this->sessions->invalidate($user->id);
            $this->phoneAccounts->forgetUser($user->id);
        });
    }

    public function resendInvite(Tenant $tenant, int $userId): void
    {
        $tenant->run(function () use ($tenant, $userId): void {
            $user = User::findOrFail($userId);

            if ($user->status !== UserStatus::Invited) {
                throw new LogicException('Only users who have not yet accepted can be re-invited.');
            }

            if ($user->is_oidc_user) {
                $idpTenantId = $tenant->getAttribute('idp_tenant_id');
                InviteUserToIamJob::dispatch($user->id, is_scalar($idpTenantId) ? (string) $idpTenantId : null);

                return;
            }

            $user->notify(new WelcomeNotification(Password::broker()->createToken($user)));
        });
    }

    /**
     * Turns off two-step verification for a user who has lost their phone and their recovery codes, for when no one
     * in the workspace can reset it for them (say, its only administrator). They set it up again at their next
     * sign-in if the workspace requires it, and are emailed that support reset it.
     *
     * @param Tenant $tenant
     * @param int $userId
     */
    public function resetTwoStep(Tenant $tenant, int $userId): void
    {
        $tenant->run(function () use ($userId): void {
            $user = User::findOrFail($userId);

            if (! $user->hasMfaEnabled()) {
                throw new LogicException('This user does not have two-step verification on.');
            }

            $this->mfa->disable($user, reset: true);
        });
    }

    /** Lifts a suspension so the user can sign in again. */
    public function unlock(Tenant $tenant, int $userId): void
    {
        $tenant->run(function () use ($userId): void {
            $user = User::findOrFail($userId);

            if ($user->status !== UserStatus::Suspended) {
                throw new LogicException('Only suspended users can be unlocked.');
            }

            $user->update(['status' => UserStatus::Active]);
        });
    }
}
