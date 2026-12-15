<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data;

use App\Models\Landlord\UssdChannel;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A USSD code as the people who manage it see it. Its callback URL can't be shown again, as only a hash is kept.
 */
final class UssdChannelData extends Data
{
    /**
     * @param int $id
     * @param string $name
     * @param string|null $serviceCode
     * @param string|null $providerUserId
     * @param list<string> $allowedIps
     * @param bool $isActive
     * @param string|null $lastRefusedIp
     * @param CarbonImmutable|null $lastRefusedAt
     */
    public function __construct(
        public int $id,
        public string $name,
        /** Null until the provider has given one. */
        public string|null $serviceCode,
        public string|null $providerUserId,
        /** Empty allows every address. */
        public array $allowedIps,
        public bool $isActive,
        /** The last address turned away because it isn't in the list. */
        public string|null $lastRefusedIp,
        public CarbonImmutable|null $lastRefusedAt,
    ) {}

    public static function fromModel(UssdChannel $channel): self
    {
        return new self(
            id: $channel->id,
            name: $channel->name,
            serviceCode: $channel->service_code,
            providerUserId: $channel->provider_user_id,
            allowedIps: $channel->allowed_ips,
            isActive: $channel->is_active,
            lastRefusedIp: $channel->last_refused_ip,
            lastRefusedAt: $channel->last_refused_at?->toImmutable(),
        );
    }
}
