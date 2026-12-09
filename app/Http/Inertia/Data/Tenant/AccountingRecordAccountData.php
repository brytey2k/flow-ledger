<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * A branch (its petty cash) or a cost code (its expenses), and the Business account picked for it.
 */
final class AccountingRecordAccountData extends Data
{
    public function __construct(
        public int $id,
        /** The branch's name, or the cost code's "CODE · Name". */
        public string $label,
        /** The cost code's department, shown beside its label; null for branches. */
        public string|null $department,
        public BusinessAccountData|null $account,
    ) {}
}
