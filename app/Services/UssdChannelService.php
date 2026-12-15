<?php

declare(strict_types=1);

namespace App\Services;

use App\Features\Ussd;
use App\Features\UssdSharedCodes;
use App\Models\Landlord\UssdChannel;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Laravel\Pennant\Feature;

/** The USSD codes a tenant's staff can dial. */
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

    /** @return Collection<int, UssdChannel> the active codes: the tenant's own first, then the shared ones it may use */
    public function dialableBy(Tenant $tenant): Collection
    {
        if (! $this->isOffered($tenant)) {
            return new Collection();
        }

        $withShared = $this->maySharedCodesBeUsed($tenant);

        return UssdChannel::query()
            ->where('is_active', true)
            ->where(fn(Builder $query) => $query
                ->where('tenant_id', $tenant->tenantId())
                ->when($withShared, fn(Builder $query) => $query->orWhereNull('tenant_id')))
            ->orderByRaw('tenant_id IS NULL')
            ->orderBy('name')
            ->get();
    }
}
