<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Currency;
use App\Models\Tenant\Level;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Data;

/**
 * The choices of the branch form's selects, labelled as the form shows them.
 */
final class BranchFormOptions extends Data
{
    /**
     * @param list<OptionData> $levels by position: "Head Office (Position: 1)"
     * @param list<OptionData> $currencies by code: "Ghana Cedi (GHS)"
     * @param list<OptionData> $parents the branches it can sit under, by name: "Accra (Region)"
     */
    public function __construct(
        public array $levels,
        public array $currencies,
        public array $parents,
    ) {}

    /**
     * @param Collection<int, Level> $levels
     * @param Collection<int, Currency> $currencies
     * @param Collection<int, Branch> $parents with their level loaded
     */
    public static function fromModels(Collection $levels, Collection $currencies, Collection $parents): self
    {
        return new self(
            levels: array_values($levels->map(static fn(Level $level): OptionData => new OptionData(
                value: (string) $level->id,
                label: __('branches.level_option', ['name' => $level->name, 'position' => $level->position]),
            ))->all()),
            currencies: array_values($currencies->map(static fn(Currency $currency): OptionData => new OptionData(
                value: (string) $currency->id,
                label: "{$currency->name} ({$currency->short_name})",
            ))->all()),
            parents: array_values($parents->map(static fn(Branch $branch): OptionData => new OptionData(
                value: (string) $branch->id,
                label: "{$branch->name} ({$branch->level->name})",
            ))->all()),
        );
    }
}
