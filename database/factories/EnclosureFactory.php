<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Enclosure>
 */
class EnclosureFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $types = ['Volcanic', 'Tundra', 'Jungle', 'Aquatic', 'Desert'];

        return [
            'name' => fake()->words(2, true).' Enclosure',
            'type' => fake()->randomElement($types),
            'capacity' => fake()->numberBetween(1, 10),
        ];
    }
}
