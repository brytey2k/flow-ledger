<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data;

use Spatie\LaravelData\Data;

/**
 * How many USSD sessions there were each month.
 */
final class UssdUsageData extends Data
{
    /**
     * @param list<string> $months
     * @param list<UssdUsageRowData> $byCode
     * @param list<UssdUsageRowData> $byTenant
     */
    public function __construct(
        /** Each month's name, the current one first. */
        public array $months,
        public array $byCode,
        /** Only for the shared codes: a tenant's own codes are all its own. */
        public array $byTenant,
    ) {}
}
