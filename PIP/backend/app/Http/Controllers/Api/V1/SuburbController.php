<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Suburb\StoreSuburbRequest;
use App\Http\Requests\Suburb\UpdateSuburbRequest;
use App\Http\Resources\SuburbResource;
use App\Jobs\IndexEntityJob;
use App\Models\Suburb;
use App\Services\EntitySearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SuburbController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return SuburbResource::collection(
            $this->paginateOrAll(Suburb::query()->with('municipality')->latest(), $request)
        );
    }

    public function store(StoreSuburbRequest $request): SuburbResource
    {
        $suburb = Suburb::query()->create([...$request->validated(), 'user_id' => $request->user()->id]);
        IndexEntityJob::dispatch('suburb', $suburb->id);

        return new SuburbResource($suburb->load('municipality'));
    }

    public function show(Request $request, Suburb $suburb): SuburbResource
    {
        return new SuburbResource($suburb->load('municipality'));
    }

    public function update(UpdateSuburbRequest $request, Suburb $suburb): SuburbResource
    {
        $suburb->update($request->validated());
        IndexEntityJob::dispatch('suburb', $suburb->id);

        return new SuburbResource($suburb->fresh('municipality'));
    }

    public function destroy(Request $request, Suburb $suburb, EntitySearchService $searchService): JsonResponse
    {
        $suburb->delete();
        $searchService->delete('suburb', $suburb->id);

        return response()->json(['message' => 'Deleted']);
    }
}
