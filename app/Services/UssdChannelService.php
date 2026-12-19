<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UssdProvider;
use App\Features\Ussd;
use App\Features\UssdOwnCodes;
use App\Features\UssdSharedCodes;
use App\Models\Landlord\UssdChannel;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Laravel\Pennant\Feature;
use SensitiveParameter;

/** The USSD codes a tenant's staff can dial, and the managing of codes. */
class UssdChannelService
{
    public function isOffered(Tenant $tenant): bool
    {
        return Feature::for($tenant)->active(Ussd::class);
    }

    /** Whether the tenant may use the shared codes, which Flow Ledger pays for. */
    public function maySharedCodesBeUsed(Tenant $tenant): bool
    {
        return $this->isOffered($tenant) && Feature::for($tenant)->active(UssdSharedCodes::class);
    }

    /** Whether the tenant's staff may dial its own codes: an add-on on top of USSD. */
    public function mayOwnCodesBeUsed(Tenant $tenant): bool
    {
        return $this->isOffered($tenant) && Feature::for($tenant)->active(UssdOwnCodes::class);
    }

    /** @return Collection<int, UssdChannel> the active codes: the tenant's own first, then the shared ones it may use */
    public function dialableBy(Tenant $tenant): Collection
    {
        if (! $this->isOffered($tenant)) {
            return new Collection();
        }

        $withOwn = $this->mayOwnCodesBeUsed($tenant);
        $withShared = $this->maySharedCodesBeUsed($tenant);

        return UssdChannel::query()
            ->where('is_active', true)
            ->where(fn(Builder $query) => $query
                ->when($withOwn, fn(Builder $query) => $query->orWhere('tenant_id', $tenant->tenantId()))
                ->when($withShared, fn(Builder $query) => $query->orWhereNull('tenant_id'))
                ->when(! $withOwn && ! $withShared, fn(Builder $query) => $query->whereRaw('false')))
            ->orderByRaw('tenant_id IS NULL')
            ->orderBy('name')
            ->get();
    }

    /** @return Collection<int, UssdChannel> a tenant's own codes, or the shared ones for null */
    public function ownedBy(Tenant|null $tenant): Collection
    {
        return UssdChannel::query()->where('tenant_id', $tenant?->tenantId())->orderBy('name')->orderBy('id')->get();
    }

    /**
     * A new code is off until its provider has set it up.
     *
     * @param Tenant|null $owner null for a shared code
     * @param array{name: string, service_code: string|null, provider_user_id: string|null, allowed_ips: list<string>, is_active: bool} $details
     *
     * @return array{channel: UssdChannel, url: string} with its callback URL, which can't be read back later
     */
    public function create(Tenant|null $owner, array $details): array
    {
        $token = $this->newToken();
        $channel = UssdChannel::query()->create([
            ...$details,
            'tenant_id' => $owner?->tenantId(),
            'provider' => UssdProvider::Arkesel,
            'token_hash' => UssdChannel::hashToken($token),
            'is_active' => false,
        ]);

        return ['channel' => $channel, 'url' => $this->callbackUrl($token)];
    }

    /** Gives a code a new callback URL. The old one stops working at once. */
    public function replaceUrl(UssdChannel $channel): string
    {
        $token = $this->newToken();
        $channel->update(['token_hash' => UssdChannel::hashToken($token)]);

        return $this->callbackUrl($token);
    }

    /** The provider's known addresses, one per line. */
    public function defaultIps(): string
    {
        /** @var list<string> $ips */
        $ips = config()->array('services.arkesel.ussd_ips');

        return implode("\n", $ips);
    }

    private function newToken(): string
    {
        return Str::random(64);
    }

    /** Always on the central address, though a tenant's page is on its own. */
    private function callbackUrl(#[SensitiveParameter] string $token): string
    {
        return rtrim(config()->string('app.url'), '/') . route('api.ussd.arkesel', $token, absolute: false);
    }
}
