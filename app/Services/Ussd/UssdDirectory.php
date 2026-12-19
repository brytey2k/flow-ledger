<?php

declare(strict_types=1);

namespace App\Services\Ussd;

use App\Models\Landlord\PhoneAccount;
use App\Models\Landlord\UssdChannel;
use App\Models\Tenant;
use App\Models\Tenant\User;
use App\Services\PhoneAccountService;
use App\Services\TenantAnnouncementService;
use App\Services\UssdChannelService;
use Illuminate\Database\Eloquent\Collection;

/**
 * Which accounts a number can reach through a code. A tenant's own code only ever reaches that tenant; a shared one
 * reaches every tenant allowed to use shared codes.
 */
class UssdDirectory
{
    public function __construct(
        private readonly PhoneAccountService $accounts,
        private readonly UssdChannelService $channels,
        private readonly TenantAnnouncementService $announcements,
    ) {}

    /** @return Collection<int, PhoneAccount> the activated accounts, by organisation name; locked ones included */
    public function usable(UssdChannel $channel, string $phone): Collection
    {
        $accounts = PhoneAccount::query()->where('phone', $phone)->whereNotNull('activated_at')->with('tenant')->get();

        return $this->reachable($channel, $accounts)
            ->sortBy(fn(PhoneAccount $account): string => mb_strtolower($this->organisationName($account)))
            ->values();
    }

    /** @return Collection<int, PhoneAccount> the accounts waiting for their activation code */
    public function awaitingActivation(UssdChannel $channel, string $phone): Collection
    {
        return $this->reachable($channel, $this->accounts->awaitingActivation($phone)->load('tenant'));
    }

    /** The user behind an account, or null if this code can't be used for it right now. */
    public function userFor(UssdChannel $channel, PhoneAccount $account): User|null
    {
        return $this->reaches($channel, $account->tenant) ? $this->accounts->currentUser($account) : null;
    }

    public function organisationName(PhoneAccount $account): string
    {
        $name = $account->tenant->getAttribute('name');

        return is_string($name) && $name !== '' ? $name : $account->tenant_id;
    }

    /**
     * @param UssdChannel $channel
     * @param Collection<int, PhoneAccount> $accounts
     *
     * @return Collection<int, PhoneAccount>
     */
    private function reachable(UssdChannel $channel, Collection $accounts): Collection
    {
        return $accounts->filter(fn(PhoneAccount $account): bool => $this->userFor($channel, $account) !== null)->values();
    }

    /** Suspension and maintenance are checked here because the middleware that does it runs only on a tenant's own address. */
    private function reaches(UssdChannel $channel, Tenant $tenant): bool
    {
        $isOffered = $channel->isShared()
            ? $this->channels->maySharedCodesBeUsed($tenant)
            : $channel->tenant_id === $tenant->tenantId() && $this->channels->mayOwnCodesBeUsed($tenant);

        return $isOffered && ! $tenant->isSuspended() && ! $this->announcements->get($tenant)['maintenance_mode'];
    }
}
