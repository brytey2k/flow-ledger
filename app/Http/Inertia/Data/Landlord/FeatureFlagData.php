<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use App\Enums\FeatureFlag;
use Spatie\LaravelData\Data;

/**
 * A feature flag, and whether it is on for the tenant a page is about.
 */
final class FeatureFlagData extends Data
{
    public function __construct(
        /** The flag's key, such as `multiCurrency`: what the forms submit. */
        public string $value,
        public string $label,
        /** Whether the flag is on for the page's tenant; false on pages about every tenant. */
        public bool $enabled,
    ) {}

    public static function fromEnum(FeatureFlag $flag, bool $enabled = false): self
    {
        return new self(value: $flag->value, label: $flag->label(), enabled: $enabled);
    }
}
