<?php

namespace Database\Factories;

use App\Models\PointOfInterest;
use App\Models\PoiTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PoiTranslation>
 */
class PoiTranslationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'point_of_interest_id' => PointOfInterest::factory(),
            'locale' => 'en',
            'note' => fake()->sentence(),
            'manually_edited_at' => null,
            'source_stale' => false,
        ];
    }
}
