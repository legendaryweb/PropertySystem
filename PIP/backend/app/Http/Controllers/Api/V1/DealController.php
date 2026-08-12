<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\RunDealPipelineAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\DealResource;
use App\Models\Deal;
use App\Models\Property;
use App\Services\Ai\AiDecisionPipeline;
use App\Services\Deal\DealEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DealController extends Controller
{
    public function __construct(
        private DealEngineService $dealEngineService,
        private RunDealPipelineAction $runDealPipelineAction,
        private AiDecisionPipeline $aiDecisionPipeline,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $deals = Deal::query()
            ->where('user_id', $request->user()->id)
            ->with('property')
            ->when($request->query('stage'), fn ($q, $stage) => $q->where('stage', $stage))
            ->orderByDesc('composite_rank')
            ->get();

        return DealResource::collection($deals);
    }

    public function show(Request $request, Deal $deal): DealResource
    {
        abort_if($deal->user_id !== $request->user()->id, 403);

        return new DealResource($deal->load('property'));
    }

    public function dismiss(Request $request, Deal $deal): DealResource
    {
        abort_if($deal->user_id !== $request->user()->id, 403);

        return new DealResource($this->dealEngineService->dismiss($deal)->load('property'));
    }

    public function rescore(Request $request, Deal $deal): DealResource
    {
        abort_if($deal->user_id !== $request->user()->id, 403);

        $updated = $this->runDealPipelineAction->execute($deal->property, $request->user()->id);

        return new DealResource($updated);
    }

    public function explain(Request $request, Deal $deal): JsonResponse
    {
        abort_if($deal->user_id !== $request->user()->id, 403);

        $property = $deal->property;
        $response = $this->aiDecisionPipeline->run('explain_deal', [
            'address' => $property->address,
            'investment_score' => $deal->investment_score,
            'risk_score' => $deal->risk_score,
            'composite_rank' => $deal->composite_rank,
        ], userId: $request->user()->id);

        return response()->json($response->toArray());
    }
}
