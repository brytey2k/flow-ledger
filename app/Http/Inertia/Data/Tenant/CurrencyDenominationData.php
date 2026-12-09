<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\CurrencyDenominationType;
use App\Http\Inertia\Data\OptionData;
use App\Models\Tenant\CurrencyDenomination;
use Spatie\LaravelData\Data;

/**
 * A note or coin of a currency, as the Denominations pages show it.
 */
final class CurrencyDenominationData extends Data
{
    public function __construct(
        public int $id,
        public string $label,
        public CurrencyDenominationType $type,
        /** The face value as stored, to four decimal places, for the edit form. */
        public string $value,
        /** The face value to two decimal places with thousands separators, as the list shows it. */
        public string $formattedValue,
        public int $sortOrder,
    ) {}

    public static function fromModel(CurrencyDenomination $denomination): self
    {
        return new self(
            id: $denomination->id,
            label: $denomination->label,
            type: $denomination->type,
            value: $denomination->value,
            formattedValue: number_format((float) $denomination->value, 2),
            sortOrder: $denomination->sort_order,
        );
    }

    /**
     * The denomination types, for the type selects, labelled in the user's language.
     *
     * @return list<OptionData>
     */
    public static function typeOptions(): array
    {
        return array_map(
            fn(CurrencyDenominationType $type): OptionData => new OptionData(
                value: $type->value,
                label: __('cash_count.denominations.types.' . $type->value),
            ),
            CurrencyDenominationType::cases(),
        );
    }
}
