<?php

namespace Database\Factories;

use App\Models\TaxEntity;
use App\Models\TaxEntityRelationship;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaxEntityRelationship>
 */
class TaxEntityRelationshipFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'source_entity_id' => TaxEntity::factory(),
            'target_entity_id' => TaxEntity::factory(),
            'type' => 'shareholding',
            'share_count' => 1,
            'share_class' => 'ordinary',
        ];
    }
}
