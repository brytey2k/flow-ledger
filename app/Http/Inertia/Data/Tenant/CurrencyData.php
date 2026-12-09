<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Currency;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A currency as the Currencies and Denominations pages show it.
 */
final class CurrencyData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        /** The ISO 4217 code, such as GHS. */
        public string $shortName,
        public string $symbol,
        public CarbonImmutable|null $createdAt,
    ) {}

    public static function fromModel(Currency $currency): self
    {
        return new self(
            id: $currency->id,
            name: $currency->name,
            shortName: $currency->short_name,
            symbol: $currency->symbol,
            createdAt: $currency->created_at?->toImmutable(),
        );
    }
}
