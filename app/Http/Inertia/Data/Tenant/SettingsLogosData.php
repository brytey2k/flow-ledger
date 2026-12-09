<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * Where the organisation's uploaded logos are served from; null where none was uploaded.
 */
final class SettingsLogosData extends Data
{
    public function __construct(
        public string|null $lightUrl,
        public string|null $darkUrl,
        /** The square icon the collapsed sidebar shows. */
        public string|null $smallUrl,
    ) {}
}
