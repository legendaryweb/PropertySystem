<?php

namespace Tests\Support;

use App\Models\EntityGrant;
use App\Models\OwnershipEntity;
use App\Models\User;

trait CreatesGrantedEntity
{
    /**
     * @return array{user: User, entity: OwnershipEntity}
     */
    protected function ownerWithEntity(string $kind = 'personal', string $name = 'Personal'): array
    {
        $user = User::factory()->create();
        $entity = OwnershipEntity::factory()->create([
            'kind' => $kind,
            'legal_name' => $name,
            'created_by' => $user->id,
        ]);
        EntityGrant::factory()->create([
            'ownership_entity_id' => $entity->id,
            'user_id' => $user->id,
            'grant_level' => 'owner',
        ]);

        return ['user' => $user, 'entity' => $entity];
    }
}
