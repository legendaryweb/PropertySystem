<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\TaxEntity\StoreTaxEntityRequest;
use App\Http\Requests\TaxEntity\UpdateTaxEntityRequest;
use App\Http\Resources\TaxEntityResource;
use App\Models\TaxEntity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TaxEntityController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return TaxEntityResource::collection(
            $this->paginateOrAll(
                TaxEntity::query()->visibleTo($request->user())->latest(),
                $request,
            )
        );
    }

    public function store(StoreTaxEntityRequest $request): TaxEntityResource
    {
        $entity = TaxEntity::query()->create([
            ...$request->validated(),
            'created_by' => $request->user()?->id,
        ]);

        return new TaxEntityResource($entity);
    }

    public function show(Request $request, string $taxEntity): TaxEntityResource
    {
        $entity = TaxEntity::query()->visibleTo($request->user())->findOrFail($taxEntity);

        return new TaxEntityResource($entity);
    }

    public function update(UpdateTaxEntityRequest $request, string $taxEntity): TaxEntityResource
    {
        $user = $request->user();

        $entity = TaxEntity::query()->visibleTo($user)->findOrFail($taxEntity);

        if (! $entity->isCreator($user)) {
            abort(403, 'Only the creator may update a tax entity.');
        }

        $entity->update($request->validated());

        return new TaxEntityResource($entity->fresh());
    }

    public function destroy(Request $request, string $taxEntity): JsonResponse
    {
        $user = $request->user();

        $entity = TaxEntity::query()->visibleTo($user)->findOrFail($taxEntity);

        if (! $entity->isCreator($user)) {
            abort(403, 'Only the creator may delete a tax entity.');
        }

        $entity->delete();

        return response()->json(['message' => 'Deleted']);
    }
}
