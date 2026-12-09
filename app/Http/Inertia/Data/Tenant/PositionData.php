<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Position;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A position as the Positions pages show it.
 */
final class PositionData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public CarbonImmutable|null $createdAt,
    ) {}

    public static function fromModel(Position $position): self
    {
        return new self(
            id: $position->id,
            name: $position->name,
            createdAt: $position->created_at?->toImmutable(),
        );
    }
}
