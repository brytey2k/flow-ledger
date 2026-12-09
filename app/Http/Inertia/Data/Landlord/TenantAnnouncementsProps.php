<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * The props of Landlord/Tenants/Announcements: the tenant's banner and maintenance settings.
 */
final class TenantAnnouncementsProps extends Data
{
    public function __construct(
        public LandlordTenantData $tenant,
        /** The banner's text; empty when no banner shows. */
        public string $announcementMessage,
        /** `info` or `warning`. */
        public string $announcementLevel,
        public bool $maintenanceMode,
        public string $maintenanceMessage,
    ) {}
}
