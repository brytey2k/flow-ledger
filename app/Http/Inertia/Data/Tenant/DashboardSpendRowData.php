<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A sum of disbursements and how many there were, for a month or a branch on the dashboard.
 */
final class DashboardSpendRowData extends Data
{
    public function __construct(
        /** The month ("Oct 2026", in the page's language) or the branch's name. */
        public string $label,
        /** The sum as number_format() writes it, "1,234.50". */
        public string $total,
        public int $count,
    ) {}

    /**
     * @param array{month: string, month_label: string, total: float, count: int} $row
     */
    public static function fromMonth(array $row): self
    {
        $month = CarbonImmutable::createFromFormat('!Y-m', $row['month']);

        return new self(
            label: $month instanceof CarbonImmutable ? $month->translatedFormat('M Y') : $row['month_label'],
            total: number_format((float) $row['total'], 2),
            count: $row['count'],
        );
    }

    /**
     * @param array{branch_id: int, branch_name: string, total: float, count: int} $row
     */
    public static function fromBranch(array $row): self
    {
        return new self(
            label: $row['branch_name'],
            total: number_format((float) $row['total'], 2),
            count: $row['count'],
        );
    }
}
