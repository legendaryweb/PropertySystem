<?php

namespace Database\Factories;

use App\Models\EntityGrant;
use App\Models\OwnershipEntity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EntityGrant>
 */
class EntityGrantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ownership_entity_id' => OwnershipEntity::factory(),
            'user_id' => User::factory(),
            'grant_level' => 'owner',
        ];
    }
}
