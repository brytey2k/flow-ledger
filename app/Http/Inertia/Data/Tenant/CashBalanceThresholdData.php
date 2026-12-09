<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\CashBalanceThreshold;
use Spatie\LaravelData\Data;

/**
 * A branch's low cash balance alert rule.
 */
final class CashBalanceThresholdData extends Data
{
    /**
     * @param int $id
     * @param string $thresholdAmount
     * @param int $cooldownMinutes
     * @param bool $isActive
     * @param list<int> $notificationUserIds the users alerted when the balance falls below the threshold
     */
    public function __construct(
        public int $id,
        /** The balance the alert fires below, to two places: "500.00". */
        public string $thresholdAmount,
        /** How long after one alert before the next may go out. */
        public int $cooldownMinutes,
        public bool $isActive,
        public array $notificationUserIds,
    ) {}

    public static function fromModel(CashBalanceThreshold $threshold): self
    {
        return new self(
            id: $threshold->id,
            thresholdAmount: (string) $threshold->threshold_amount,
            cooldownMinutes: (int) $threshold->cooldown_minutes,
            isActive: (bool) $threshold->is_active,
            notificationUserIds: array_values(array_map(intval(...), (array) $threshold->notification_user_ids)),
        );
    }
}
