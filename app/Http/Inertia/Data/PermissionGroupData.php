<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data;

use App\Enums\Tenant\PermissionCategory;
use App\Enums\Tenant\PermissionKey;
use App\Models\Permission;
use Spatie\LaravelData\Data;

/**
 * The permissions of one category, as a permission picker groups them (the PermissionSelector component). Used by the
 * tenant's role and user permission pages and by the landlord's pages for a tenant's roles and users.
 */
final class PermissionGroupData extends Data
{
    /**
     * @param PermissionCategory $category
     * @param string $label the category's name in the user's language
     * @param list<PermissionOptionData> $permissions in the order they were given
     */
    public function __construct(
        public PermissionCategory $category,
        public string $label,
        public array $permissions,
    ) {}

    /**
     * Groups the permissions by their category, in the order the categories are declared; a permission with no known
     * key goes under Other. Categories with no permissions are left out.
     *
     * @param iterable<Permission> $permissions
     *
     * @return list<self>
     */
    public static function groupsOf(iterable $permissions): array
    {
        $byCategory = [];
        foreach ($permissions as $permission) {
            $category = PermissionKey::tryFrom($permission->name)?->category() ?? PermissionCategory::Other;
            $byCategory[$category->value][] = PermissionOptionData::fromModel($permission);
        }

        $groups = [];
        foreach (PermissionCategory::cases() as $category) {
            if (isset($byCategory[$category->value])) {
                $groups[] = new self(
                    category: $category,
                    label: $category->label(),
                    permissions: $byCategory[$category->value],
                );
            }
        }

        return $groups;
    }
}
