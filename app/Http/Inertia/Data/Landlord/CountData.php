<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

/**
 * A labelled count: records of one status, or rows a data tool removed.
 */
final class CountData extends Data
{
    public function __construct(
        /** The key as words, such as "In Workflow" for `in_workflow`. */
        public string $label,
        public int $count,
    ) {}

    /**
     * @param array<array-key, mixed> $counts keyed by status or table, in the order to show them
     *
     * @return list<self>
     */
    public static function listOf(array $counts): array
    {
        $list = [];
        foreach ($counts as $key => $count) {
            $list[] = new self(label: Str::headline((string) $key), count: is_numeric($count) ? (int) $count : 0);
        }

        return $list;
    }
}
