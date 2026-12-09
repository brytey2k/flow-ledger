<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Staff/Import.
 */
final class StaffImportProps extends Data
{
    /**
     * @param list<string> $importErrors why rows of the last import were skipped, one message per row
     */
    public function __construct(
        public array $importErrors,
    ) {}
}
