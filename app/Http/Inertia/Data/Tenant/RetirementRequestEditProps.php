<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/RetirementRequests/Edit.
 */
final class RetirementRequestEditProps extends Data
{
    /**
     * @param int $retirementId
     * @param string|null $notes
     * @param bool $noMoneySpent whether it was saved as "nothing was spent"
     * @param list<RetirementFormItemData> $items the saved expenditure lines
     * @param RetirementAdvanceData $advance the advance being retired
     * @param list<OptionData> $costCodes every cost code, by code, labelled "CODE — Name"
     */
    public function __construct(
        public int $retirementId,
        public string|null $notes,
        public bool $noMoneySpent,
        public array $items,
        public RetirementAdvanceData $advance,
        public array $costCodes,
    ) {}
}
