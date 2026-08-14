<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Complex\StoreComplexRequest;
use App\Http\Requests\Complex\UpdateComplexRequest;
use App\Http\Resources\ComplexResource;
use App\Jobs\IndexEntityJob;
use App\Models\Complex;
use App\Services\EntitySearchService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ComplexController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return ComplexResource::collection(
            Complex::query()->where('user_id', $request->user()->id)->with(['suburb', 'developer', 'managingAgent', 'bodyCorporate'])->latest()->get()
        );
    }

    public function store(StoreComplexRequest $request): ComplexResource
    {
        $complex = Complex::query()->create([...$request->validated(), 'user_id' => $request->user()->id]);
        IndexEntityJob::dispatch('complex', $complex->id);

        return new ComplexResource($complex->load(['suburb', 'developer', 'managingAgent', 'bodyCorporate']));
    }

    public function show(Request $request, Complex $complex): ComplexResource
    {
        abort_if($complex->user_id !== $request->user()->id, 403);

        return new ComplexResource($complex->load(['suburb', 'developer', 'managingAgent', 'bodyCorporate']));
    }

    public function update(UpdateComplexRequest $request, Complex $complex): ComplexResource
    {
        abort_if($complex->user_id !== $request->user()->id, 403);
        $complex->update($request->validated());
        IndexEntityJob::dispatch('complex', $complex->id);

        return new ComplexResource($complex->fresh(['suburb', 'developer', 'managingAgent', 'bodyCorporate']));
    }

    public function destroy(Request $request, Complex $complex, EntitySearchService $searchService): \Illuminate\Http\JsonResponse
    {
        abort_if($complex->user_id !== $request->user()->id, 403);
        $complex->delete();
        $searchService->delete('complex', $complex->id);

        return response()->json(['message' => 'Deleted']);
    }
}
