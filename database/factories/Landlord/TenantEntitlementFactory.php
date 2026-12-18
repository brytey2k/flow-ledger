<?php

declare(strict_types=1);

namespace Database\Factories\Landlord;

use App\Enums\BillingStatus;
use App\Models\Landlord\TenantEntitlement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantEntitlement>
 */
class TenantEntitlementFactory extends Factory
{
    protected $model = TenantEntitlement::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'version' => 1,
            'status' => BillingStatus::Active,
            'plan' => 'flow-ledger-standard',
            'features' => [],
            'limits' => ['staff' => null],
            'read_only' => false,
            'received_at' => now(),
        ];
    }

    public function pastDue(): static
    {
        return $this->state(['status' => BillingStatus::PastDue]);
    }

    public function suspended(): static
    {
        return $this->state(['status' => BillingStatus::Suspended, 'read_only' => true]);
    }
}
