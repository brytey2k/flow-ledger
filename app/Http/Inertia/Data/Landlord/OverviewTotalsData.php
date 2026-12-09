<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * The platform overview's tiles: totals across every customer.
 */
final class OverviewTotalsData extends Data
{
    public function __construct(
        public int $tenants,
        /** Customers whose reading flags a problem, or that have not been read yet. */
        public int $needingAttention,
        public int $failedJobs,
        public int $blockedStages,
    ) {}
}
