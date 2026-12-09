<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use App\Models\Landlord\TenantHealthSnapshot;
use App\Models\Tenant;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Data;

/**
 * One customer's row on the platform overview, from its last stored health reading.
 */
final class OverviewTenantData extends Data
{
    /**
     * @param string $id
     * @param string $name the organisation's name, or its id when it has none
     * @param bool $suspended
     * @param bool $hasSnapshot whether the last reading could read the customer's database
     * @param string|null $lastActivityAgo as "2 hours ago"; null when never (or not read)
     * @param string|null $lastBackupAgo
     * @param string|null $lastRestoreTestAgo
     * @param bool $read whether the customer has been read at all
     * @param list<string> $attention the reasons the last reading flagged
     * @param string|null $readAgo when the last reading was taken, as "4 minutes ago"
     */
    public function __construct(
        public string $id,
        public string $name,
        public bool $suspended,
        public bool $hasSnapshot,
        public string|null $lastActivityAgo,
        public string|null $lastBackupAgo,
        public string|null $lastRestoreTestAgo,
        public bool $read,
        public array $attention,
        public string|null $readAgo,
    ) {}

    public static function fromReading(Tenant $tenant, TenantHealthSnapshot|null $reading): self
    {
        $snapshot = $reading?->snapshot;
        $name = LandlordTenantData::nameOf($tenant);

        return new self(
            id: $tenant->tenantId(),
            name: $name !== '' ? $name : $tenant->tenantId(),
            suspended: $tenant->isSuspended(),
            hasSnapshot: $snapshot !== null && $snapshot !== [],
            lastActivityAgo: self::ago($snapshot['last_activity_at'] ?? null),
            lastBackupAgo: self::ago($snapshot['last_backup_at'] ?? null),
            lastRestoreTestAgo: self::ago($snapshot['last_backup_verified_at'] ?? null),
            read: $reading !== null,
            attention: $reading !== null ? array_values(array_filter($reading->attention, is_string(...))) : [],
            readAgo: $reading?->captured_at->diffForHumans(),
        );
    }

    /**
     * A stored date as "2 hours ago"; null when there is none.
     *
     * @param mixed $value
     */
    public static function ago(mixed $value): string|null
    {
        return is_string($value) && $value !== '' ? Carbon::parse($value)->diffForHumans() : null;
    }
}
