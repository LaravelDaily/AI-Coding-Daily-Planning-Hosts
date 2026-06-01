<?php

namespace Database\Factories;

use App\Models\AiUsageCounter;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiUsageCounter>
 */
class AiUsageCounterFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'period' => now()->format('Y-m'),
            'assist_count' => 0,
            'translation_count' => 0,
        ];
    }

    public function nearLimit(): static
    {
        return $this->state(fn (array $attributes) => [
            'assist_count' => 95,
            'translation_count' => 95,
        ]);
    }
}
