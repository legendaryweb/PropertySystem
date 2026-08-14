<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\EstateAgent\StoreEstateAgentRequest;
use App\Http\Requests\EstateAgent\UpdateEstateAgentRequest;
use App\Http\Resources\EstateAgentResource;
use App\Jobs\IndexEntityJob;
use App\Models\EstateAgent;
use App\Services\EntitySearchService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EstateAgentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return EstateAgentResource::collection(EstateAgent::query()->where('user_id', $request->user()->id)->latest()->get());
    }

    public function store(StoreEstateAgentRequest $request): EstateAgentResource
    {
        $agent = EstateAgent::query()->create([...$request->validated(), 'user_id' => $request->user()->id]);
        IndexEntityJob::dispatch('estate_agent', $agent->id);

        return new EstateAgentResource($agent);
    }

    public function show(Request $request, EstateAgent $estateAgent): EstateAgentResource
    {
        abort_if($estateAgent->user_id !== $request->user()->id, 403);

        return new EstateAgentResource($estateAgent);
    }

    public function update(UpdateEstateAgentRequest $request, EstateAgent $estateAgent): EstateAgentResource
    {
        abort_if($estateAgent->user_id !== $request->user()->id, 403);
        $estateAgent->update($request->validated());
        IndexEntityJob::dispatch('estate_agent', $estateAgent->id);

        return new EstateAgentResource($estateAgent->fresh());
    }

    public function destroy(Request $request, EstateAgent $estateAgent, EntitySearchService $searchService): \Illuminate\Http\JsonResponse
    {
        abort_if($estateAgent->user_id !== $request->user()->id, 403);
        $estateAgent->delete();
        $searchService->delete('estate_agent', $estateAgent->id);

        return response()->json(['message' => 'Deleted']);
    }
}
