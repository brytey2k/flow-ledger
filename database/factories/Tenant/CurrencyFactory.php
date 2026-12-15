<?php

declare(strict_types=1);

namespace Database\Factories\Tenant;

use App\Models\Tenant\Currency;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Currency>
 */
class CurrencyFactory extends Factory
{
    protected $model = Currency::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true) . ' Dollar',
            // As long as the column allows: unique() forgets between tests, but a test database can keep earlier currencies.
            'short_name' => Str::upper(Str::random(10)),
            'symbol' => fake()->unique()->randomElement(['$', '€', '£', '¥', '₵', '₦', 'Fr']),
        ];
    }
}
