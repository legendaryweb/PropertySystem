<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CreateKnowledgeFactAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Knowledge\StoreKnowledgeFactRequest;
use App\Http\Resources\KnowledgeFactResource;
use App\Models\KnowledgeFact;
use App\Services\Knowledge\KnowledgeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class KnowledgeFactController extends Controller
{
    public function __construct(
        private KnowledgeService $knowledgeService,
        private CreateKnowledgeFactAction $createKnowledgeFactAction,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $facts = $this->knowledgeService->queryFacts(
            userId: $request->user()->id,
            entityType: $request->query('entity_type'),
            entityId: $request->integer('entity_id') ?: null,
            factKey: $request->query('fact_key'),
            minConfidence: $request->has('min_confidence') ? (float) $request->query('min_confidence') : null,
        );

        return KnowledgeFactResource::collection($facts);
    }

    public function store(StoreKnowledgeFactRequest $request): KnowledgeFactResource
    {
        $fact = $this->createKnowledgeFactAction->execute(
            userId: $request->user()->id,
            entityType: $request->string('entity_type')->toString(),
            entityId: $request->integer('entity_id'),
            factKey: $request->string('fact_key')->toString(),
            factValue: $request->input('fact_value'),
            evidenceIds: $request->input('evidence_ids'),
            confidence: (float) $request->input('confidence', 0.5),
            verificationStatus: $request->input('verification_status'),
        );

        return new KnowledgeFactResource($fact);
    }

    public function show(Request $request, KnowledgeFact $knowledgeFact): KnowledgeFactResource
    {
        abort_if($knowledgeFact->user_id !== $request->user()->id, 403);

        return new KnowledgeFactResource($knowledgeFact->load('evidence'));
    }

    public function evidence(Request $request, KnowledgeFact $knowledgeFact): AnonymousResourceCollection
    {
        abort_if($knowledgeFact->user_id !== $request->user()->id, 403);

        return \App\Http\Resources\EvidenceResource::collection($knowledgeFact->evidence);
    }
}
