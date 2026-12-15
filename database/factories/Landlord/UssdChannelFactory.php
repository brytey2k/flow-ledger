<?php

declare(strict_types=1);

namespace Database\Factories\Landlord;

use App\Enums\UssdProvider;
use App\Models\Landlord\UssdChannel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<UssdChannel>
 */
class UssdChannelFactory extends Factory
{
    protected $model = UssdChannel::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tenant_id' => null,
            'name' => 'Main code',
            'provider' => UssdProvider::Arkesel,
            'service_code' => '*928*' . fake()->unique()->numberBetween(1000, 999999) . '#',
            'provider_user_id' => 'USSD_' . fake()->lexify('????'),
            'token_hash' => hash('sha256', Str::random(40)),
            'allowed_ips' => [],
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
