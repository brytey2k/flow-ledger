<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A tenant as the tenants list shows it.
 */
final class TenantRowData extends Data
{
    /**
     * @param string $id
     * @param string $name the organisation's name; empty when it has none (the list then offers no reset)
     * @param list<string> $domains
     * @param CarbonImmutable|null $createdAt
     * @param bool $suspended
     * @param bool $idpLinked whether the tenant is linked to an IdP tenant
     * @param string|null $idpTenantName the linked IdP tenant's name, when the IdP could be asked
     */
    public function __construct(
        public string $id,
        public string $name,
        public array $domains,
        public CarbonImmutable|null $createdAt,
        public bool $suspended,
        public bool $idpLinked,
        public string|null $idpTenantName,
    ) {}

    /**
     * @param Tenant $tenant
     * @param array<string, string> $idpTenantNames IdP tenant names keyed by id
     */
    public static function fromModel(Tenant $tenant, array $idpTenantNames): self
    {
        $idpTenantId = $tenant->getAttribute('idp_tenant_id');
        $idpTenantId = is_scalar($idpTenantId) ? trim((string) $idpTenantId) : '';
        $idpTenantName = $idpTenantId !== '' ? ($idpTenantNames[$idpTenantId] ?? null) : null;
        $createdAt = $tenant->getAttribute('created_at');

        return new self(
            id: $tenant->tenantId(),
            name: LandlordTenantData::nameOf($tenant),
            domains: array_values($tenant->domains->pluck('domain')->map(static fn(mixed $domain): string => is_string($domain) ? $domain : '')->all()),
            createdAt: $createdAt instanceof \DateTimeInterface ? CarbonImmutable::instance($createdAt) : null,
            suspended: $tenant->isSuspended(),
            idpLinked: $idpTenantId !== '',
            idpTenantName: is_string($idpTenantName) && trim($idpTenantName) !== '' ? $idpTenantName : null,
        );
    }
}
