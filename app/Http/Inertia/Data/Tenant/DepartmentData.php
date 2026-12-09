<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Department;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A department as the Departments pages show it.
 */
final class DepartmentData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public CarbonImmutable|null $createdAt,
    ) {}

    public static function fromModel(Department $department): self
    {
        return new self(
            id: $department->id,
            name: $department->name,
            createdAt: $department->created_at?->toImmutable(),
        );
    }
}
