<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\CurrencyDenomination;
use Spatie\LaravelData\Data;

/**
 * A note or coin the cash count form asks a quantity of.
 */
final class CashCountDenominationData extends Data
{
    public function __construct(
        public int $id,
        /** note or coin */
        public string $type,
        public string $label,
        /** The face value, for adding up the count as it is typed. */
        public float $value,
        /** The face value as the form shows it: "50.00". */
        public string $formattedValue,
    ) {}

    public static function fromModel(CurrencyDenomination $denomination): self
    {
        return new self(
            id: $denomination->id,
            type: $denomination->type->value,
            label: $denomination->label,
            value: (float) $denomination->value,
            formattedValue: number_format((float) $denomination->value, 2),
        );
    }
}
