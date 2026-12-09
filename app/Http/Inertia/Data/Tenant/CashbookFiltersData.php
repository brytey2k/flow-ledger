<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The filters a branch's cashbook is narrowed by, as they are in the URL; null where one is not set.
 */
final class CashbookFiltersData extends Data
{
    public function __construct(
        /** debit or credit */
        public string|null $type,
        /** Y-m-d */
        public string|null $dateFrom,
        /** Y-m-d */
        public string|null $dateTo,
        public string|null $description,
        public string|null $amountMin,
        public string|null $amountMax,
    ) {}

    /**
     * @param array{type?: string, date_from?: string, date_to?: string, description?: string, amount_min?: string, amount_max?: string} $filters
     */
    public static function fromArray(array $filters): self
    {
        return new self(
            type: self::stringOrNull($filters['type'] ?? null),
            dateFrom: self::stringOrNull($filters['date_from'] ?? null),
            dateTo: self::stringOrNull($filters['date_to'] ?? null),
            description: self::stringOrNull($filters['description'] ?? null),
            amountMin: self::stringOrNull($filters['amount_min'] ?? null),
            amountMax: self::stringOrNull($filters['amount_max'] ?? null),
        );
    }

    private static function stringOrNull(mixed $value): string|null
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
