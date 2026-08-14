<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inspection\StoreInspectionRequest;
use App\Http\Requests\Inspection\UpdateInspectionRequest;
use App\Http\Resources\InspectionResource;
use App\Jobs\IndexEntityJob;
use App\Models\Inspection;
use App\Services\EntitySearchService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class InspectionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return InspectionResource::collection(
            Inspection::query()->where('user_id', $request->user()->id)->with('property')->latest()->get()
        );
    }

    public function store(StoreInspectionRequest $request): InspectionResource
    {
        $inspection = Inspection::query()->create([...$request->validated(), 'user_id' => $request->user()->id]);
        IndexEntityJob::dispatch('inspection', $inspection->id);

        return new InspectionResource($inspection->load('property'));
    }

    public function show(Request $request, Inspection $inspection): InspectionResource
    {
        abort_if($inspection->user_id !== $request->user()->id, 403);

        return new InspectionResource($inspection->load('property'));
    }

    public function update(UpdateInspectionRequest $request, Inspection $inspection): InspectionResource
    {
        abort_if($inspection->user_id !== $request->user()->id, 403);
        $inspection->update($request->validated());
        IndexEntityJob::dispatch('inspection', $inspection->id);

        return new InspectionResource($inspection->fresh('property'));
    }

    public function destroy(Request $request, Inspection $inspection, EntitySearchService $searchService): \Illuminate\Http\JsonResponse
    {
        abort_if($inspection->user_id !== $request->user()->id, 403);
        $inspection->delete();
        $searchService->delete('inspection', $inspection->id);

        return response()->json(['message' => 'Deleted']);
    }
}
