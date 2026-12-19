<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Settings/Index.
 */
final class SettingsIndexProps extends Data
{
    /**
     * @param SettingsLogosData $logos
     * @param list<OptionData> $costCodes every cost code, labelled "CODE — Name (Department)"
     * @param int|null $defaultAdvanceCostCodeId
     * @param bool $requireExpenseSourceDocuments
     * @param bool $requireRetirementSourceDocuments
     * @param RetirementReminderSettingsData $retirementReminders
     * @param list<OptionData> $roles every role, by name
     * @param list<OptionData> $branches every branch, by name
     * @param int|null $ssoDefaultBranchId
     * @param string|null $ssoStaffRoleName
     * @param bool $eaziHrStaffSync
     * @param bool $eaziHrConfigured
     * @param int $eaziHrLinkedStaff
     * @param string $eaziHrState
     * @param int $eaziHrUnlinkedStaff
     */
    public function __construct(
        public SettingsLogosData $logos,
        public array $costCodes,
        /** The cost code new advances get when they are raised without one. */
        public int|null $defaultAdvanceCostCodeId,
        public bool $requireExpenseSourceDocuments,
        public bool $requireRetirementSourceDocuments,
        public RetirementReminderSettingsData $retirementReminders,
        public array $roles,
        public array $branches,
        /** The branch users signing in through single sign-on for the first time are placed in. */
        public int|null $ssoDefaultBranchId,
        /** The IAM role that marks a single sign-on user as staff. */
        public string|null $ssoStaffRoleName,
        /** Whether this organisation takes its staff records from Eazi HR. */
        public bool $eaziHrStaffSync,
        /** Whether the server knows Eazi HR's IAM client, without which no staff record can arrive. */
        public bool $eaziHrConfigured,
        /** How many staff members Eazi HR has sent. */
        public int $eaziHrLinkedStaff,
        /** `off`, `adopting` or `syncing`: how far Eazi HR has taken the link. */
        public string $eaziHrState,
        /** Current staff Eazi HR has neither linked nor left out, which keep the link from syncing. */
        public int $eaziHrUnlinkedStaff,
    ) {}
}
