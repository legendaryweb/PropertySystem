<?php

namespace App\Http\Controllers\Concerns;

use App\Domain\Auth\GrantLevel;
use App\Exceptions\ScopeViolationException;
use App\Models\OwnershipEntity;
use App\Models\User;
use Illuminate\Http\Request;

trait AuthorizesEntities
{
    protected function requireOwnershipEntityId(Request $request): string
    {
        return $request->validate([
            'ownership_entity_id' => ['required', 'uuid'],
        ])['ownership_entity_id'];
    }

    protected function entityVisibleTo(User $user, string $id): OwnershipEntity
    {
        return OwnershipEntity::query()
            ->visibleTo($user)
            ->with('grants')
            ->findOrFail($id);
    }

    protected function entityWritableBy(User $user, string $id): OwnershipEntity
    {
        $entity = $this->entityVisibleTo($user, $id);
        $level = $entity->grantLevelFor($user);
        if ($level === null || ! $level->atLeast(GrantLevel::Admin)) {
            abort(403, 'Writing property records requires an admin grant or higher.');
        }

        return $entity;
    }

    protected function entityOwnedBy(User $user, string $id): OwnershipEntity
    {
        $entity = $this->entityVisibleTo($user, $id);
        if ($entity->grantLevelFor($user) !== GrantLevel::Owner) {
            abort(403, 'Only the owner may delete or transfer this entity.');
        }

        return $entity;
    }

    protected function entityAdministrableBy(User $user, string $id): OwnershipEntity
    {
        $entity = $this->entityVisibleTo($user, $id);
        $level = $entity->grantLevelFor($user);
        if ($level === null || ! $level->atLeast(GrantLevel::Admin)) {
            abort(403, 'Changing assumptions or strategy requires an admin grant.');
        }

        return $entity;
    }

    /**
     * @param  list<string>  $ids
     * @return list<OwnershipEntity>
     */
    protected function entitiesIntegrableBy(User $user, array $ids): array
    {
        $entities = [];
        foreach ($ids as $id) {
            $entity = OwnershipEntity::query()->visibleTo($user)->with('grants')->find($id);
            if ($entity === null) {
                throw new ScopeViolationException;
            }
            $level = $entity->grantLevelFor($user);
            if ($level === null || ! $level->atLeast(GrantLevel::Integrate)) {
                throw new ScopeViolationException;
            }
            $entities[] = $entity;
        }

        return $entities;
    }
}
