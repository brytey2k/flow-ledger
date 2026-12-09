<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use Spatie\LaravelData\Data;

/**
 * How many requests of one type a branch had denied or cancelled.
 */
final class DeniedCancelledRowData extends Data
{
    public function __construct(
        /** advance or expense */
        public string $type,
        /** denied or cancelled */
        public string $status,
        public int $count,
        /** Formatted as number_format() does. */
        public string $total,
        public string $breakdownUrl,
    ) {}
}
