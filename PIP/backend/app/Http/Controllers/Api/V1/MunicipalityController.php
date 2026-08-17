<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Municipality\StoreMunicipalityRequest;
use App\Http\Requests\Municipality\UpdateMunicipalityRequest;
use App\Http\Resources\MunicipalityResource;
use App\Jobs\IndexEntityJob;
use App\Models\Municipality;
use App\Services\EntitySearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MunicipalityController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return MunicipalityResource::collection(
            $this->paginateOrAll(Municipality::query()->latest(), $request)
        );
    }

    public function store(StoreMunicipalityRequest $request): MunicipalityResource
    {
        $municipality = Municipality::query()->create([...$request->validated(), 'user_id' => $request->user()->id]);
        IndexEntityJob::dispatch('municipality', $municipality->id);

        return new MunicipalityResource($municipality);
    }

    public function show(Request $request, Municipality $municipality): MunicipalityResource
    {
        return new MunicipalityResource($municipality);
    }

    public function update(UpdateMunicipalityRequest $request, Municipality $municipality): MunicipalityResource
    {
        $municipality->update($request->validated());
        IndexEntityJob::dispatch('municipality', $municipality->id);

        return new MunicipalityResource($municipality->fresh());
    }

    public function destroy(Request $request, Municipality $municipality, EntitySearchService $searchService): JsonResponse
    {
        $municipality->delete();
        $searchService->delete('municipality', $municipality->id);

        return response()->json(['message' => 'Deleted']);
    }
}
