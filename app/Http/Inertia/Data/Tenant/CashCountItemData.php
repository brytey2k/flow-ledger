<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\CashCountItem;
use Spatie\LaravelData\Data;

/**
 * One denomination's line of a recorded cash count.
 */
final class CashCountItemData extends Data
{
    public function __construct(
        public int $id,
        /** note or coin; a line whose denomination is gone counts as a note. */
        public string $type,
        public string $label,
        /** The denomination's face value: "50.00". */
        public string $value,
        public int $quantity,
        /** quantity × value: "250.00". */
        public string $subtotal,
    ) {}

    public static function fromModel(CashCountItem $item): self
    {
        return new self(
            id: $item->id,
            type: $item->denomination?->type->value ?? 'note',
            label: $item->denomination_label,
            value: number_format((float) $item->denomination_value, 2),
            quantity: $item->quantity,
            subtotal: number_format((float) $item->subtotal, 2),
        );
    }
}
