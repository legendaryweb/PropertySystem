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
            $this->paginateOrAll(TaxEntity::query()->latest(), $request)
        );
    }

    public function store(StoreTaxEntityRequest $request): TaxEntityResource
    {
        $entity = TaxEntity::query()->create([...$request->validated(), 'created_by' => $request->user()?->id]);

        return new TaxEntityResource($entity);
    }

    public function show(Request $request, TaxEntity $taxEntity): TaxEntityResource
    {
        return new TaxEntityResource($taxEntity);
    }

    public function update(UpdateTaxEntityRequest $request, TaxEntity $taxEntity): TaxEntityResource
    {
        $taxEntity->update($request->validated());

        return new TaxEntityResource($taxEntity->fresh());
    }

    public function destroy(Request $request, TaxEntity $taxEntity): JsonResponse
    {
        $taxEntity->delete();

        return response()->json(['message' => 'Deleted']);
    }
}
