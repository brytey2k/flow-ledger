<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use App\Enums\Tenant\PermissionKey;
use Spatie\LaravelData\Data;

/**
 * One permission of the landlord's read-only permissions catalogue.
 */
final class CataloguePermissionData extends Data
{
    public function __construct(
        /** The permission's name as stored, such as "create level". */
        public string $key,
        /** The name in title case, such as "Create Level". */
        public string $label,
    ) {}

    public static function fromEnum(PermissionKey $permission): self
    {
        return new self(key: $permission->value, label: ucwords($permission->value));
    }
}
