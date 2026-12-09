<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Reports/RetirementReminders.
 */
final class RetirementRemindersProps extends Data
{
    /**
     * @param string $dateFrom
     * @param string $dateTo
     * @param list<OptionData> $branches the branches the user may filter by
     * @param string|null $branchId
     * @param list<RetirementReminderRowData> $rows most reminded first
     * @param int $totalReminders
     * @param string $totalOutstanding the advances' sum, formatted as number_format() does
     */
    public function __construct(
        public string $dateFrom,
        public string $dateTo,
        public array $branches,
        public string|null $branchId,
        public array $rows,
        public int $totalReminders,
        public string $totalOutstanding,
    ) {}
}
