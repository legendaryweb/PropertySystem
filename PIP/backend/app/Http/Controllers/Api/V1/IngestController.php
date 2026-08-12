<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\IngestDataAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ingest\IngestDataRequest;
use Illuminate\Http\JsonResponse;

class IngestController extends Controller
{
    public function __construct(
        private IngestDataAction $ingestDataAction,
    ) {}

    public function store(IngestDataRequest $request): JsonResponse
    {
        $result = $this->ingestDataAction->execute(
            type: $request->string('type')->toString(),
            payload: $request->payload(),
            userId: $request->user()->id,
        );

        return response()->json(['data' => $result], 201);
    }
}
