<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data;

use Spatie\LaravelData\Data;

final class UssdUsageRowData extends Data
{
    /**
     * @param string $label
     * @param list<int> $sessions
     */
    public function __construct(
        public string $label,
        /** One count for each month, in the same order. */
        public array $sessions,
    ) {}
}
