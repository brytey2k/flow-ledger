<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * An advance that has had overdue retirement reminders.
 */
final class RetirementReminderRowData extends Data
{
    public function __construct(
        public int $paymentRequestId,
        public string|null $staffName,
        public string|null $branchName,
        /** The advance, formatted as number_format() does. */
        public string $amount,
        public CarbonImmutable|null $disbursedAt,
        /** Whole days since it was disbursed. */
        public int $daysOverdue,
        public int $reminderCount,
        public CarbonImmutable|null $lastReminderDate,
    ) {}
}
