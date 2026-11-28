<?php

declare(strict_types=1);

namespace Database\Factories\Tenant;

use App\Enums\Tenant\LedgerAccountRole;
use App\Models\Tenant\AccountingAccountMapping;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccountingAccountMapping>
 */
class AccountingAccountMappingFactory extends Factory
{
    protected $model = AccountingAccountMapping::class;

    /**
     * The tenant's staff advances account.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role' => LedgerAccountRole::StaffAdvances,
            'mappable_type' => null,
            'mappable_id' => null,
            'business_account_id' => fake()->unique()->numberBetween(1, 1_000_000),
            'business_account_code' => (string) fake()->numberBetween(1000, 9999),
            'business_account_name' => fake()->words(3, true),
        ];
    }
}
