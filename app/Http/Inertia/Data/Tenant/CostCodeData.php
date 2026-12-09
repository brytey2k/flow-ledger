<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\CostCode;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A cost code as the Cost Codes pages show it.
 */
final class CostCodeData extends Data
{
    public function __construct(
        public int $id,
        public string $code,
        public string $name,
        public int $departmentId,
        /** The department's name; null when the department was deleted, or where the page does not show it. */
        public string|null $departmentName,
        public CarbonImmutable|null $createdAt,
    ) {}

    public static function fromModel(CostCode $costCode): self
    {
        return new self(
            id: $costCode->id,
            code: $costCode->code,
            name: $costCode->name,
            departmentId: $costCode->department_id,
            departmentName: $costCode->relationLoaded('department') ? $costCode->department?->name : null,
            createdAt: $costCode->created_at?->toImmutable(),
        );
    }
}
