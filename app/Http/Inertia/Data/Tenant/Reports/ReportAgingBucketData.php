<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use Spatie\LaravelData\Data;

/**
 * One aging bucket's summary tile: how many items have waited that long, and what they add up to.
 */
final class ReportAgingBucketData extends Data
{
    public function __construct(
        /** The bucket's key, as `reports.<report>.buckets.<key>` names it ("0_30", "61_plus"). */
        public string $key,
        public int $count,
        /** The bucket's sum of money, formatted as number_format() does; null where the report shows none. */
        public string|null $total,
    ) {}
}
