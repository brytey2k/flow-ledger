<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/CostCodes/Create.
 */
final class CostCodeCreateProps extends Data
{
    /**
     * @param list<OptionData> $departments the departments a cost code can belong to, by name
     */
    public function __construct(
        public array $departments,
    ) {}
}
