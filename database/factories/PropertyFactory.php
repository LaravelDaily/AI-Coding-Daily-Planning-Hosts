<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->company().' Guest House',
            'address' => fake()->streetAddress().', '.fake()->city(),
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'wifi_ssid' => fake()->word().'-wifi',
            'wifi_password' => fake()->password(8, 12),
            'checkin_time' => '15:00',
            'checkout_time' => '11:00',
            'emergency_contact' => fake()->phoneNumber(),
            'status' => 'active',
            'on_free_tier' => true,
            'total_scans' => 0,
            'last_scanned_at' => null,
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'suspended',
        ]);
    }
}
