<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Developer\StoreDeveloperRequest;
use App\Http\Requests\Developer\UpdateDeveloperRequest;
use App\Http\Resources\DeveloperResource;
use App\Jobs\IndexEntityJob;
use App\Models\Developer;
use App\Services\EntitySearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DeveloperController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return DeveloperResource::collection(
            $this->paginateOrAll(Developer::query()->latest(), $request)
        );
    }

    public function store(StoreDeveloperRequest $request): DeveloperResource
    {
        $developer = Developer::query()->create([...$request->validated(), 'user_id' => $request->user()->id]);
        IndexEntityJob::dispatch('developer', $developer->id);

        return new DeveloperResource($developer);
    }

    public function show(Request $request, Developer $developer): DeveloperResource
    {
        return new DeveloperResource($developer);
    }

    public function update(UpdateDeveloperRequest $request, Developer $developer): DeveloperResource
    {
        $developer->update($request->validated());
        IndexEntityJob::dispatch('developer', $developer->id);

        return new DeveloperResource($developer->fresh());
    }

    public function destroy(Request $request, Developer $developer, EntitySearchService $searchService): JsonResponse
    {
        $developer->delete();
        $searchService->delete('developer', $developer->id);

        return response()->json(['message' => 'Deleted']);
    }
}
