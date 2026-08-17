<?php

namespace Database\Factories;

use App\Models\TaxEntity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaxEntity>
 */
class TaxEntityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => fake()->randomElement(['personal', 'business', 'trust']),
            'name' => fake()->company(),
            'tax_reference_number' => fake()->optional()->numerify('##########'),
        ];
    }
}
