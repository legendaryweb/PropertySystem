<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Evidence\StoreEvidenceRequest;
use App\Http\Requests\Evidence\UpdateEvidenceRequest;
use App\Http\Resources\EvidenceResource;
use App\Jobs\IndexEntityJob;
use App\Models\Evidence;
use App\Services\EntitySearchService;
use App\Services\Knowledge\EvidenceService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EvidenceController extends Controller
{
    public function __construct(
        private EvidenceService $evidenceService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $items = Evidence::query()
            ->where('user_id', $request->user()->id)
            ->when($request->query('entity_type'), fn ($q, $type) => $q->where('entity_type', $type))
            ->when($request->integer('entity_id'), fn ($q, $id) => $q->where('entity_id', $id))
            ->latest()
            ->get();

        return EvidenceResource::collection($items);
    }

    public function store(StoreEvidenceRequest $request): EvidenceResource
    {
        $evidence = $this->evidenceService->create($request->user()->id, $request->validated());
        IndexEntityJob::dispatch('evidence', $evidence->id);

        return new EvidenceResource($evidence);
    }

    public function show(Request $request, Evidence $evidence): EvidenceResource
    {
        abort_if($evidence->user_id !== $request->user()->id, 403);

        return new EvidenceResource($evidence->load('document'));
    }

    public function update(UpdateEvidenceRequest $request, Evidence $evidence): EvidenceResource
    {
        abort_if($evidence->user_id !== $request->user()->id, 403);

        $updated = $this->evidenceService->update($evidence, $request->validated());
        IndexEntityJob::dispatch('evidence', $updated->id);

        return new EvidenceResource($updated);
    }

    public function destroy(Request $request, Evidence $evidence, EntitySearchService $searchService): \Illuminate\Http\JsonResponse
    {
        abort_if($evidence->user_id !== $request->user()->id, 403);
        $evidence->delete();
        $searchService->delete('evidence', $evidence->id);

        return response()->json(['message' => 'Deleted']);
    }
}
