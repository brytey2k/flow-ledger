<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Currency;
use Spatie\LaravelData\Data;

/**
 * The currency a branch's cashbook is kept in, as its pages name it: "Ghana Cedi (₵)".
 */
final class CashbookCurrencyData extends Data
{
    public function __construct(
        public string $name,
        public string $symbol,
    ) {}

    public static function fromModel(Currency $currency): self
    {
        return new self(name: $currency->name, symbol: $currency->symbol);
    }
}
