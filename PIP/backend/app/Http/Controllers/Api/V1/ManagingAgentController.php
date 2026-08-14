<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ManagingAgent\StoreManagingAgentRequest;
use App\Http\Requests\ManagingAgent\UpdateManagingAgentRequest;
use App\Http\Resources\ManagingAgentResource;
use App\Jobs\IndexEntityJob;
use App\Models\ManagingAgent;
use App\Services\EntitySearchService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ManagingAgentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return ManagingAgentResource::collection(ManagingAgent::query()->where('user_id', $request->user()->id)->latest()->get());
    }

    public function store(StoreManagingAgentRequest $request): ManagingAgentResource
    {
        $agent = ManagingAgent::query()->create([...$request->validated(), 'user_id' => $request->user()->id]);
        IndexEntityJob::dispatch('managing_agent', $agent->id);

        return new ManagingAgentResource($agent);
    }

    public function show(Request $request, ManagingAgent $managingAgent): ManagingAgentResource
    {
        abort_if($managingAgent->user_id !== $request->user()->id, 403);

        return new ManagingAgentResource($managingAgent);
    }

    public function update(UpdateManagingAgentRequest $request, ManagingAgent $managingAgent): ManagingAgentResource
    {
        abort_if($managingAgent->user_id !== $request->user()->id, 403);
        $managingAgent->update($request->validated());
        IndexEntityJob::dispatch('managing_agent', $managingAgent->id);

        return new ManagingAgentResource($managingAgent->fresh());
    }

    public function destroy(Request $request, ManagingAgent $managingAgent, EntitySearchService $searchService): \Illuminate\Http\JsonResponse
    {
        abort_if($managingAgent->user_id !== $request->user()->id, 403);
        $managingAgent->delete();
        $searchService->delete('managing_agent', $managingAgent->id);

        return response()->json(['message' => 'Deleted']);
    }
}
