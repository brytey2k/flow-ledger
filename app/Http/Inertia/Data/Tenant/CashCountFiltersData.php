<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The filters a branch's cash count history is narrowed by, as they are in the URL; null where one is not set.
 */
final class CashCountFiltersData extends Data
{
    public function __construct(
        /** The search on who counted. */
        public string|null $query,
        /** Y-m-d */
        public string|null $dateFrom,
        /** Y-m-d */
        public string|null $dateTo,
    ) {}
}
