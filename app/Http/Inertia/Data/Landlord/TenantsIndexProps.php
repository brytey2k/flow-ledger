<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * The props of Landlord/Tenants/Index.
 */
final class TenantsIndexProps extends Data
{
    /**
     * @param list<TenantRowData> $tenants newest first
     * @param string|null $query the search the list is filtered by
     * @param string|null $status `active` or `suspended` when the list is filtered by status
     */
    public function __construct(
        public array $tenants,
        public string|null $query,
        public string|null $status,
    ) {}
}
