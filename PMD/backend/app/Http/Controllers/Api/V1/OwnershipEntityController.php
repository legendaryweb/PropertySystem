<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Auth\GrantLevel;
use App\Http\Controllers\Concerns\AuthorizesEntities;
use App\Http\Controllers\Controller;
use App\Http\Resources\OwnershipEntityResource;
use App\Models\EntityGrant;
use App\Models\OwnershipEntity;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OwnershipEntityController extends Controller
{
    use AuthorizesEntities;

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = OwnershipEntity::query()
            ->visibleTo($request->user())
            ->with('grants.user')
            ->orderBy('legal_name');

        return OwnershipEntityResource::collection($this->paginateOrAll($query, $request));
    }

    public function store(Request $request): OwnershipEntityResource
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(['personal', 'company', 'trust', 'partnership'])],
            'legal_name' => ['required', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:64'],
            'tax_number' => ['nullable', 'string', 'max:64'],
            'tax_entity_id' => ['nullable', 'uuid'],
            'tax_profile_id' => ['nullable', 'uuid'],
            'financial_year_start_month' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);

        $entity = OwnershipEntity::query()->create([
            ...$data,
            'created_by' => $request->user()->id,
        ]);
        EntityGrant::query()->create([
            'ownership_entity_id' => $entity->id,
            'user_id' => $request->user()->id,
            'grant_level' => GrantLevel::Owner->value,
        ]);

        return new OwnershipEntityResource($entity->load('grants.user'));
    }

    public function show(Request $request, string $ownership_entity): OwnershipEntityResource
    {
        return new OwnershipEntityResource($this->entityVisibleTo($request->user(), $ownership_entity)->load('grants.user'));
    }

    public function update(Request $request, string $ownership_entity): OwnershipEntityResource
    {
        $entity = $this->entityWritableBy($request->user(), $ownership_entity);
        $entity->update($request->validate([
            'legal_name' => ['sometimes', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:64'],
            'tax_number' => ['nullable', 'string', 'max:64'],
            'tax_entity_id' => ['nullable', 'uuid'],
            'tax_profile_id' => ['nullable', 'uuid'],
            'financial_year_start_month' => ['sometimes', 'integer', 'min:1', 'max:12'],
        ]));

        return new OwnershipEntityResource($entity->fresh('grants.user'));
    }

    public function storeGrant(Request $request, string $ownership_entity): JsonResponse
    {
        $entity = $this->entityAdministrableBy($request->user(), $ownership_entity);
        $data = $request->validate([
            'user_id' => ['required_without:email', 'integer', 'exists:users,id'],
            'email' => ['required_without:user_id', 'email', 'exists:users,email'],
            'grant_level' => ['required', Rule::in(['view', 'integrate', 'admin', 'owner'])],
        ]);
        $userId = isset($data['user_id'])
            ? (int) $data['user_id']
            : (int) User::query()->where('email', $data['email'] ?? '')->value('id');
        EntityGrant::query()->updateOrCreate(
            ['ownership_entity_id' => $entity->id, 'user_id' => $userId],
            ['grant_level' => $data['grant_level']],
        );

        return response()->json(['message' => 'Grant saved']);
    }

    public function destroyGrant(Request $request, string $ownership_entity, User $user): JsonResponse
    {
        $entity = $this->entityAdministrableBy($request->user(), $ownership_entity);
        EntityGrant::query()
            ->where('ownership_entity_id', $entity->id)
            ->where('user_id', $user->id)
            ->delete();

        return response()->json(['message' => 'Grant revoked']);
    }

    public function transfer(Request $request, string $ownership_entity): JsonResponse
    {
        $entity = $this->entityOwnedBy($request->user(), $ownership_entity);
        $data = $request->validate([
            'user_id' => ['required_without:email', 'integer', 'exists:users,id'],
            'email' => ['required_without:user_id', 'email', 'exists:users,email'],
        ]);
        $userId = isset($data['user_id'])
            ? (int) $data['user_id']
            : (int) User::query()->where('email', $data['email'] ?? '')->value('id');
        if ($userId === (int) $request->user()->id) {
            throw ValidationException::withMessages([
                'email' => 'Ownership is already held by this user.',
            ]);
        }
        EntityGrant::query()->updateOrCreate(
            ['ownership_entity_id' => $entity->id, 'user_id' => $userId],
            ['grant_level' => GrantLevel::Owner->value],
        );
        EntityGrant::query()
            ->where('ownership_entity_id', $entity->id)
            ->where('user_id', $request->user()->id)
            ->update(['grant_level' => GrantLevel::Admin->value]);

        return response()->json(['message' => 'Ownership transferred']);
    }

    public function destroy(Request $request, string $ownership_entity): JsonResponse
    {
        $entity = $this->entityOwnedBy($request->user(), $ownership_entity);
        if (Property::query()->where('ownership_entity_id', $entity->id)->exists()) {
            throw ValidationException::withMessages([
                'ownership_entity' => 'Clear owned stock before deleting this entity.',
            ]);
        }
        $entity->delete();

        return response()->json(['message' => 'Deleted']);
    }
}
