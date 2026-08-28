<?php

namespace Database\Factories;

use App\Models\OwnershipEntity;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ownership_entity_id' => OwnershipEntity::factory(),
            'property_uid' => (string) Str::uuid(),
            'label' => fake()->streetAddress(),
            'ownership_share_bps' => 10_000,
        ];
    }
}
