<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The filters the retirements list is narrowed by, as they are in the URL; null where one is not set.
 */
final class RetirementFiltersData extends Data
{
    public function __construct(
        /** The search on retirement number, advance number or staff name. */
        public string|null $query,
        public string|null $status,
    ) {}
}
