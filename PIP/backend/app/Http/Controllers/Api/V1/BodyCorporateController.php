<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\BodyCorporate\StoreBodyCorporateRequest;
use App\Http\Requests\BodyCorporate\UpdateBodyCorporateRequest;
use App\Http\Resources\BodyCorporateResource;
use App\Jobs\IndexEntityJob;
use App\Models\BodyCorporate;
use App\Services\EntitySearchService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BodyCorporateController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return BodyCorporateResource::collection(BodyCorporate::query()->where('user_id', $request->user()->id)->latest()->get());
    }

    public function store(StoreBodyCorporateRequest $request): BodyCorporateResource
    {
        $bodyCorporate = BodyCorporate::query()->create([...$request->validated(), 'user_id' => $request->user()->id]);
        IndexEntityJob::dispatch('body_corporate', $bodyCorporate->id);

        return new BodyCorporateResource($bodyCorporate);
    }

    public function show(Request $request, BodyCorporate $bodyCorporate): BodyCorporateResource
    {
        abort_if($bodyCorporate->user_id !== $request->user()->id, 403);

        return new BodyCorporateResource($bodyCorporate);
    }

    public function update(UpdateBodyCorporateRequest $request, BodyCorporate $bodyCorporate): BodyCorporateResource
    {
        abort_if($bodyCorporate->user_id !== $request->user()->id, 403);
        $bodyCorporate->update($request->validated());
        IndexEntityJob::dispatch('body_corporate', $bodyCorporate->id);

        return new BodyCorporateResource($bodyCorporate->fresh());
    }

    public function destroy(Request $request, BodyCorporate $bodyCorporate, EntitySearchService $searchService): \Illuminate\Http\JsonResponse
    {
        abort_if($bodyCorporate->user_id !== $request->user()->id, 403);
        $bodyCorporate->delete();
        $searchService->delete('body_corporate', $bodyCorporate->id);

        return response()->json(['message' => 'Deleted']);
    }
}
