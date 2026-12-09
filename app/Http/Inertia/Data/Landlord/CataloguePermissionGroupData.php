<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use App\Enums\Tenant\PermissionCategory;
use Spatie\LaravelData\Data;

/**
 * The permissions of one category in the landlord's permissions catalogue.
 */
final class CataloguePermissionGroupData extends Data
{
    /**
     * @param PermissionCategory $category
     * @param string $label the category's name in the user's language
     * @param list<CataloguePermissionData> $permissions in the order the enum declares them
     */
    public function __construct(
        public PermissionCategory $category,
        public string $label,
        public array $permissions,
    ) {}
}
