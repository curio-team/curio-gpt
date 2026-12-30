<?php

namespace Database\Factories;

use App\Models\UsageLimit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UsageLimit>
 */
class UsageLimitFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'model' => 'gpt-6-luna',
            'tokens' => 100_000,
            'updated_by' => null,
        ];
    }
}
