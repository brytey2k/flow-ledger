<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * When and to whom overdue-retirement reminders go.
 */
final class RetirementReminderSettingsData extends Data
{
    /**
     * @param int $gracePeriodDays
     * @param int $frequencyDays
     * @param bool $notifySubmitter
     * @param bool $notifyApprovers
     * @param list<int> $notifyRoleIds roles whose members are reminded as well
     */
    public function __construct(
        /** Days after an advance's due date before the first reminder. */
        public int $gracePeriodDays,
        /** Days between repeated reminders. */
        public int $frequencyDays,
        public bool $notifySubmitter,
        public bool $notifyApprovers,
        public array $notifyRoleIds,
    ) {}

    /**
     * @param array{grace_period_days: int, frequency_days: int, notify_submitter: bool, notify_approvers: bool, notify_role_ids: list<int>} $settings
     */
    public static function fromSettings(array $settings): self
    {
        return new self(
            gracePeriodDays: $settings['grace_period_days'],
            frequencyDays: $settings['frequency_days'],
            notifySubmitter: $settings['notify_submitter'],
            notifyApprovers: $settings['notify_approvers'],
            notifyRoleIds: $settings['notify_role_ids'],
        );
    }
}
