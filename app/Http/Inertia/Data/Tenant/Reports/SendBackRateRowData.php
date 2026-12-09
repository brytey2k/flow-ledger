<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use Spatie\LaravelData\Data;

/**
 * One approver's reviews and how many of them sent the request back.
 */
final class SendBackRateRowData extends Data
{
    public function __construct(
        public string|null $approverName,
        public int $totalActions,
        public int $sentBackCount,
        /** The percentage sent back, rounded to one place. */
        public float $rate,
    ) {}
}
