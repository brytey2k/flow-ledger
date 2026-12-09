<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Cashbook/Branches.
 */
final class CashbookBranchesProps extends Data
{
    /**
     * @param list<CashbookBranchRowData> $branches the branches the user may see, in hierarchy order
     */
    public function __construct(
        public array $branches,
    ) {}
}
