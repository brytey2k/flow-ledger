<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * A labelled count on the dashboard, such as an approval aging bucket.
 */
final class DashboardCountRowData extends Data
{
    public function __construct(
        /** The label in the page's language, "0-3 days". */
        public string $label,
        public int $count,
    ) {}

    /**
     * @param array{bucket: string, count: int} $row
     */
    public static function fromAgingBucket(array $row): self
    {
        $label = match ($row['bucket']) {
            '0-3 days' => __('dashboard.aging_buckets.0_3_days'),
            '4-7 days' => __('dashboard.aging_buckets.4_7_days'),
            '8+ days' => __('dashboard.aging_buckets.8_plus_days'),
            default => $row['bucket'],
        };

        return new self(label: $label, count: $row['count']);
    }
}
