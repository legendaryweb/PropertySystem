<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\AuthorizesEntities;
use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Models\Person;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartyController extends Controller
{
    use AuthorizesEntities;

    public function indexPeople(Request $request): JsonResponse
    {
        $entity = $this->entityVisibleTo($request->user(), $this->requireOwnershipEntityId($request));

        return response()->json([
            'data' => [
                'persons' => Person::query()->where('ownership_entity_id', $entity->id)->orderBy('name')->get(),
                'organisations' => Organisation::query()->where('ownership_entity_id', $entity->id)->orderBy('name')->get(),
            ],
        ]);
    }

    public function storePerson(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ownership_entity_id' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:255'],
            'role' => ['nullable', 'string', 'max:64'],
        ]);
        $entity = $this->entityWritableBy($request->user(), $data['ownership_entity_id']);
        $row = Person::query()->create([
            'ownership_entity_id' => $entity->id,
            'name' => $data['name'],
            'role' => $data['role'] ?? null,
        ]);

        return response()->json(['data' => $row], 201);
    }

    public function storeOrganisation(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ownership_entity_id' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:255'],
            'kind' => ['nullable', 'string', 'max:64'],
        ]);
        $entity = $this->entityWritableBy($request->user(), $data['ownership_entity_id']);
        $row = Organisation::query()->create([
            'ownership_entity_id' => $entity->id,
            'name' => $data['name'],
            'kind' => $data['kind'] ?? null,
        ]);

        return response()->json(['data' => $row], 201);
    }
}
