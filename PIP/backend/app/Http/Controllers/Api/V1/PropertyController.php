<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Property\StorePropertyRequest;
use App\Http\Requests\Property\UpdatePropertyRequest;
use App\Http\Resources\PropertyResource;
use App\Jobs\IndexEntityJob;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PropertyController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $items = Property::query()
            ->where('user_id', $request->user()->id)
            ->with(['complex', 'suburb', 'estateAgent'])
            ->latest()
            ->get();

        return PropertyResource::collection($items);
    }

    public function store(StorePropertyRequest $request): PropertyResource
    {
        $property = Property::query()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        IndexEntityJob::dispatch('property', $property->id);

        return new PropertyResource($property->load(['complex', 'suburb', 'estateAgent']));
    }

    public function show(Request $request, Property $property): PropertyResource
    {
        abort_if($property->user_id !== $request->user()->id, 403);

        return new PropertyResource($property->load(['complex', 'suburb', 'estateAgent']));
    }

    public function update(UpdatePropertyRequest $request, Property $property): PropertyResource
    {
        abort_if($property->user_id !== $request->user()->id, 403);
        $property->update($request->validated());
        IndexEntityJob::dispatch('property', $property->id);

        return new PropertyResource($property->fresh(['complex', 'suburb', 'estateAgent']));
    }

    public function destroy(Request $request, Property $property): \Illuminate\Http\JsonResponse
    {
        abort_if($property->user_id !== $request->user()->id, 403);
        $property->delete();

        return response()->json(['message' => 'Deleted']);
    }
}
