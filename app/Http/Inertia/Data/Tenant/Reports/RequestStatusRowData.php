<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use Spatie\LaravelData\Data;

/**
 * How many requests sit in one status, and what they are worth.
 */
final class RequestStatusRowData extends Data
{
    public function __construct(
        public string $status,
        public int $count,
        /** The status's share of all requests, rounded to one place. */
        public float $percent,
        /** Formatted as number_format() does. */
        public string $total,
        /** The breakdown page listing the requests; null where the report links none. */
        public string|null $breakdownUrl,
    ) {}
}
