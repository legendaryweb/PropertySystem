<?php

namespace Database\Factories;

use App\Models\OwnershipEntity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OwnershipEntity>
 */
class OwnershipEntityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kind' => 'personal',
            'legal_name' => fake()->unique()->company(),
            'created_by' => User::factory(),
        ];
    }
}
