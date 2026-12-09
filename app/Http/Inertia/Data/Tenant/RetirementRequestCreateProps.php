<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/RetirementRequests/Create.
 */
final class RetirementRequestCreateProps extends Data
{
    /**
     * @param RetirementAdvanceData $advance the disbursed advance being retired
     * @param list<RetirementLineItemData> $advanceItems the advance's own lines, for reference
     * @param list<OptionData> $costCodes every cost code, by code, labelled "CODE — Name"
     */
    public function __construct(
        public RetirementAdvanceData $advance,
        public array $advanceItems,
        public array $costCodes,
    ) {}
}
