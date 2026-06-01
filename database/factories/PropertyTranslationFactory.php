<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\PropertyTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertyTranslation>
 */
class PropertyTranslationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'locale' => 'en',
            'house_rules' => fake()->paragraph(),
            'checkin_instructions' => fake()->paragraph(),
            'local_tips' => fake()->paragraph(),
            'description' => fake()->paragraph(),
            'manually_edited_at' => null,
            'source_stale' => false,
        ];
    }

    public function locale(string $locale): static
    {
        return $this->state(fn (array $attributes) => [
            'locale' => $locale,
        ]);
    }

    public function es(): static
    {
        return $this->locale('es');
    }

    public function de(): static
    {
        return $this->locale('de');
    }

    public function fr(): static
    {
        return $this->locale('fr');
    }

    public function it(): static
    {
        return $this->locale('it');
    }

    public function ru(): static
    {
        return $this->locale('ru');
    }

    public function uk(): static
    {
        return $this->locale('uk');
    }
}
