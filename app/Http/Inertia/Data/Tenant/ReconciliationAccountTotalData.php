<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The debits and credits flow-ledger and Business each posted to one Business account in the month, formatted.
 */
final class ReconciliationAccountTotalData extends Data
{
    public function __construct(
        public string $account,
        public string $currency,
        public string $debitTotal,
        public string $businessDebitTotal,
        public string $creditTotal,
        public string $businessCreditTotal,
        /** Whether both sides agree on the debits and on the credits. */
        public bool $agrees,
    ) {}
}
