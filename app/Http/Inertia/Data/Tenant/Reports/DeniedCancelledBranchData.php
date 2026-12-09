<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use Spatie\LaravelData\Data;

/**
 * One branch's denied and cancelled requests, by type and status.
 */
final class DeniedCancelledBranchData extends Data
{
    /**
     * @param string $branchName
     * @param list<DeniedCancelledRowData> $rows
     */
    public function __construct(
        public string $branchName,
        public array $rows,
    ) {}
}
