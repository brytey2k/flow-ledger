<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Accounting/Settings.
 */
final class AccountingSettingsProps extends Data
{
    /**
     * @param bool $enabled
     * @param string|null $baseUrl
     * @param string|null $liveFrom
     * @param string|null $resource
     * @param list<AccountingRoleAccountData> $organisationAccounts the roles the whole organisation shares one account for
     * @param list<AccountingRecordAccountData> $branchAccounts every branch, by name
     * @param list<AccountingRecordAccountData> $costCodeAccounts every cost code, by code
     * @param int $waitingOnAccounts
     * @param bool $canViewPostings
     */
    public function __construct(
        public bool $enabled,
        /** The Business address journals go to. */
        public string|null $baseUrl,
        /** The first day whose movements are sent, "2026-08-31". */
        public string|null $liveFrom,
        /** The Business organisation the journals belong to, set from the sign-in organisation; null until linked. */
        public string|null $resource,
        public array $organisationAccounts,
        public array $branchAccounts,
        public array $costCodeAccounts,
        /** How many journals wait for an account to be picked. */
        public int $waitingOnAccounts,
        /** Whether the user may open the ledger postings list. */
        public bool $canViewPostings,
    ) {}
}
