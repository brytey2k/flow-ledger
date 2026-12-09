<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/CostCodes/Edit.
 */
final class CostCodeEditProps extends Data
{
    /**
     * @param CostCodeData $costCode
     * @param list<OptionData> $departments the departments a cost code can belong to, by name
     * @param CostCodeAbilities $can
     */
    public function __construct(
        public CostCodeData $costCode,
        public array $departments,
        public CostCodeAbilities $can,
    ) {}
}
