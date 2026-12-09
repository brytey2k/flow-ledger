<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data;

use App\Models\Permission;
use Spatie\LaravelData\Data;

/**
 * One permission a permission picker offers: its id, which the form submits, and its name as the picker shows it.
 */
final class PermissionOptionData extends Data
{
    public function __construct(
        public int $id,
        /** The permission's name in title case, such as "Create Level". */
        public string $label,
    ) {}

    public static function fromModel(Permission $permission): self
    {
        return new self(
            id: $permission->id,
            label: ucwords($permission->name),
        );
    }
}
