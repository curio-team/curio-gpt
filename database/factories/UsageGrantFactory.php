<?php

namespace Database\Factories;

use App\Models\UsageGrant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UsageGrant>
 */
class UsageGrantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->student(),
            'model' => 'gpt-6-luna',
            'tokens' => 50_000,
            'reason' => null,
            'granted_by' => null,
            'expires_at' => now()->addDay()->startOfDay(),
        ];
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subMinute()]);
    }
}
