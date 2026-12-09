<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * The props of Landlord/Permissions/Index.
 */
final class PermissionsCatalogueProps extends Data
{
    /**
     * @param list<CataloguePermissionGroupData> $groups the categories that have permissions, in declaration order
     * @param int $totalPermissions
     */
    public function __construct(
        public array $groups,
        public int $totalPermissions,
    ) {}
}
