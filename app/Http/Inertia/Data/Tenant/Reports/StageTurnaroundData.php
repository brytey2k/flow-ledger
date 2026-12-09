<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use Spatie\LaravelData\Data;

/**
 * How long one workflow stage took to act on, over the report's period. Hours are rounded to one place; the matching
 * days (hours / 24, rounded to one place) are there for durations shown in days.
 */
final class StageTurnaroundData extends Data
{
    public function __construct(
        public string $stageName,
        public int $count,
        public int $approved,
        public int $sentBack,
        public float $avgHours,
        public float $minHours,
        public float $maxHours,
        public float $avgDays,
        public float $minDays,
        public float $maxDays,
    ) {}

    /**
     * @param array{stage_name: string, count: int, approved: int, sent_back: int, avg_hours: float, min_hours: float, max_hours: float} $stage
     */
    public static function fromReport(array $stage): self
    {
        return new self(
            stageName: $stage['stage_name'],
            count: $stage['count'],
            approved: $stage['approved'],
            sentBack: $stage['sent_back'],
            avgHours: $stage['avg_hours'],
            minHours: $stage['min_hours'],
            maxHours: $stage['max_hours'],
            avgDays: round($stage['avg_hours'] / 24, 1),
            minDays: round($stage['min_hours'] / 24, 1),
            maxDays: round($stage['max_hours'] / 24, 1),
        );
    }
}
