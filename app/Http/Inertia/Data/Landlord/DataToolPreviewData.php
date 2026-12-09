<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * What running a data tool would affect, as its preview counted it.
 */
final class DataToolPreviewData extends Data
{
    /**
     * @param string $tool the previewed tool's key
     * @param list<CountData> $counts the rows it would affect, by table
     */
    public function __construct(
        public string $tool,
        public array $counts,
    ) {}

    /**
     * The preview the preview route flashed, if it is well formed.
     *
     * @param mixed $preview
     */
    public static function fromSession(mixed $preview): self|null
    {
        if (! is_array($preview) || ! is_string($preview['tool'] ?? null) || ! is_array($preview['counts'] ?? null)) {
            return null;
        }

        return new self(tool: $preview['tool'], counts: CountData::listOf($preview['counts']));
    }
}
