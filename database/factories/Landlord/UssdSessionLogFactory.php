<?php

declare(strict_types=1);

namespace Database\Factories\Landlord;

use App\Enums\UssdSessionOutcome;
use App\Models\Landlord\UssdChannel;
use App\Models\Landlord\UssdSessionLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UssdSessionLog>
 */
class UssdSessionLogFactory extends Factory
{
    protected $model = UssdSessionLog::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'ussd_channel_id' => UssdChannel::factory(),
            'tenant_id' => null,
            'outcome' => UssdSessionOutcome::Finished,
            'started_at' => now()->subMinute(),
            'last_activity_at' => now(),
        ];
    }
}
