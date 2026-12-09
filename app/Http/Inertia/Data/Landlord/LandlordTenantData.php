<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use App\Models\Tenant;
use Spatie\LaravelData\Data;

/**
 * The tenant a landlord page is about: its id, which every route takes, and the name the page shows.
 */
final class LandlordTenantData extends Data
{
    public function __construct(
        public string $id,
        /** The organisation's name, or its id when it has none. */
        public string $name,
    ) {}

    public static function fromModel(Tenant $tenant): self
    {
        $name = self::nameOf($tenant);

        return new self(
            id: $tenant->tenantId(),
            name: $name !== '' ? $name : $tenant->tenantId(),
        );
    }

    /**
     * The tenant's organisation name, trimmed; empty when it has none.
     *
     * @param Tenant $tenant
     */
    public static function nameOf(Tenant $tenant): string
    {
        $name = $tenant->getAttribute('name');

        return is_scalar($name) ? trim((string) $name) : '';
    }
}
