<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Observation\StoreObservationRequest;
use App\Http\Requests\Observation\UpdateObservationRequest;
use App\Http\Resources\ObservationResource;
use App\Jobs\IndexEntityJob;
use App\Models\Observation;
use App\Services\EntitySearchService;
use App\Services\Knowledge\ObservationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ObservationController extends Controller
{
    public function __construct(
        private ObservationService $observationService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $items = Observation::query()
            ->where('user_id', $request->user()->id)
            ->when($request->query('entity_type'), fn ($q, $type) => $q->where('entity_type', $type))
            ->when($request->integer('entity_id'), fn ($q, $id) => $q->where('entity_id', $id))
            ->latest('observed_at')
            ->get();

        return ObservationResource::collection($items);
    }

    public function store(StoreObservationRequest $request): ObservationResource
    {
        $observation = $this->observationService->create($request->user()->id, $request->validated());
        IndexEntityJob::dispatch('observation', $observation->id);

        return new ObservationResource($observation);
    }

    public function show(Request $request, Observation $observation): ObservationResource
    {
        abort_if($observation->user_id !== $request->user()->id, 403);

        return new ObservationResource($observation);
    }

    public function update(UpdateObservationRequest $request, Observation $observation): ObservationResource
    {
        abort_if($observation->user_id !== $request->user()->id, 403);

        return new ObservationResource($this->observationService->update($observation, $request->validated()));
    }

    public function destroy(Request $request, Observation $observation, EntitySearchService $searchService): \Illuminate\Http\JsonResponse
    {
        abort_if($observation->user_id !== $request->user()->id, 403);
        $observation->delete();
        $searchService->delete('observation', $observation->id);

        return response()->json(['message' => 'Deleted']);
    }
}
