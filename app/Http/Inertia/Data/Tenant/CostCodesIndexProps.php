<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/CostCodes/Index.
 */
final class CostCodesIndexProps extends Data
{
    /**
     * @param list<CostCodeData> $costCodes ordered by code
     * @param list<OptionData> $departments the department filter's choices, by name
     * @param string|null $query the search the list is filtered by
     * @param int|null $departmentId the department the list is filtered by
     * @param CostCodeAbilities $can
     */
    public function __construct(
        public array $costCodes,
        public array $departments,
        public string|null $query,
        public int|null $departmentId,
        public CostCodeAbilities $can,
    ) {}
}
