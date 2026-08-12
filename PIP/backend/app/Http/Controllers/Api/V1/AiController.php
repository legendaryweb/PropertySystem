<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ai\CompleteAiRequest;
use App\Services\Ai\AiDecisionPipeline;
use Illuminate\Http\JsonResponse;

class AiController extends Controller
{
    public function __construct(
        private AiDecisionPipeline $aiDecisionPipeline,
    ) {}

    public function complete(CompleteAiRequest $request): JsonResponse
    {
        $response = $this->aiDecisionPipeline->run(
            task: $request->string('task')->toString(),
            data: $request->input('data', []),
            facts: $request->input('facts', []),
            userId: $request->user()->id,
        );

        return response()->json($response->toArray());
    }
}
