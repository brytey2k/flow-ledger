<?php

declare(strict_types=1);

namespace Database\Factories\Landlord;

use App\Models\Landlord\PhoneAccount;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<PhoneAccount>
 */
class PhoneAccountFactory extends Factory
{
    protected $model = PhoneAccount::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => fake()->unique()->numberBetween(1, 1000000),
            'phone' => fake()->unique()->numerify('+23324#######'),
            'pin' => Hash::make('2580'),
            'activated_at' => now(),
        ];
    }

    public function awaitingActivation(string $code = '482913'): static
    {
        return $this->state([
            'activated_at' => null,
            'activation_code' => Hash::make($code),
            'activation_expires_at' => now()->addMinutes(10),
        ]);
    }
}
