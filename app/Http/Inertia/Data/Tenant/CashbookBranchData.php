<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Branch;
use Spatie\LaravelData\Data;

/**
 * The branch a cashbook or cash count page is about: enough to name it and link back to it.
 */
final class CashbookBranchData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
    ) {}

    public static function fromModel(Branch $branch): self
    {
        return new self(id: $branch->id, name: $branch->name);
    }
}
