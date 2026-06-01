<?php

namespace Database\Factories;

use App\Models\PointOfInterest;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PointOfInterest>
 */
class PointOfInterestFactory extends Factory
{
    /**
     * @var list<string>
     */
    private const CATEGORIES = ['restaurant', 'transport', 'shop', 'pharmacy', 'other'];

    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'category' => fake()->randomElement(self::CATEGORIES),
            'name' => fake()->company(),
            'address' => fake()->streetAddress(),
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'sort_order' => fake()->numberBetween(0, 10),
        ];
    }
}
