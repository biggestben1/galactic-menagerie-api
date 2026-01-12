<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Animal>
 */
class AnimalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $environments = ['Volcanic', 'Tundra', 'Jungle', 'Aquatic', 'Desert'];
        $species = ['Magma-Crab', 'Ice-Walker', 'Jungle-Spider', 'Aqua-Whale', 'Sand-Serpent', 'T-Rex', 'Frost-Bear'];

        return [
            'species' => fake()->randomElement($species),
            'preferred_environment' => fake()->randomElement($environments),
            'name' => fake()->firstName(),
            'enclosure_id' => null,
        ];
    }
}
