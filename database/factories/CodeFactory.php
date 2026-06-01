<?php

namespace Database\Factories;

use App\Models\Code;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Code>
 */
class CodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'slug' => Str::lower(Str::random(12)),
            'activation_code' => Str::upper(Str::random(8)),
            'property_id' => null,
            'activated_at' => null,
        ];
    }

    public function unclaimed(): static
    {
        return $this->state(fn (array $attributes) => [
            'property_id' => null,
            'activated_at' => null,
        ]);
    }

    public function claimed(): static
    {
        return $this->state(function (array $attributes) {
            $property = Property::factory()->create();

            return [
                'property_id' => $property->id,
                'activated_at' => now(),
            ];
        });
    }
}
