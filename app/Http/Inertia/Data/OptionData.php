<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data;

use Spatie\LaravelData\Data;

/**
 * One choice of a select: the value it submits and the label it shows.
 */
final class OptionData extends Data
{
    public function __construct(
        public string $value,
        public string $label,
    ) {}
}
