<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\AuthorizesEntities;
use App\Http\Controllers\Controller;
use App\Http\Resources\ComplexResource;
use App\Models\AgmRecord;
use App\Models\BodyCorporate;
use App\Models\Complex;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ComplexController extends Controller
{
    use AuthorizesEntities;

    public function index(Request $request): AnonymousResourceCollection
    {
        $entity = $this->entityVisibleTo($request->user(), $this->requireOwnershipEntityId($request));
        $rows = Complex::query()
            ->where('ownership_entity_id', $entity->id)
            ->with(['bodyCorporates', 'agmRecords'])
            ->orderBy('name')
            ->get();

        return ComplexResource::collection($rows);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ownership_entity_id' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:255'],
            'suburb' => ['nullable', 'string', 'max:255'],
        ]);
        $entity = $this->entityWritableBy($request->user(), $data['ownership_entity_id']);
        $row = Complex::query()->create([
            'ownership_entity_id' => $entity->id,
            'name' => $data['name'],
            'suburb' => $data['suburb'] ?? null,
        ]);

        return response()->json(['data' => $row], 201);
    }

    public function storeBodyCorporate(Request $request, Complex $complex): JsonResponse
    {
        $this->entityWritableBy($request->user(), $complex->ownership_entity_id);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'managing_agent' => ['nullable', 'string', 'max:255'],
        ]);
        $row = BodyCorporate::query()->create([
            'complex_id' => $complex->id,
            ...$data,
        ]);

        return response()->json(['data' => $row], 201);
    }

    public function storeAgm(Request $request, Complex $complex): JsonResponse
    {
        $this->entityWritableBy($request->user(), $complex->ownership_entity_id);
        $data = $request->validate([
            'held_on' => ['required', 'date'],
            'resolution' => ['nullable', 'string'],
        ]);
        $row = AgmRecord::query()->create([
            'ownership_entity_id' => $complex->ownership_entity_id,
            'complex_id' => $complex->id,
            ...$data,
        ]);

        return response()->json(['data' => $row], 201);
    }
}
