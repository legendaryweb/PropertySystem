<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Property\StorePropertyRequest;
use App\Http\Requests\Property\UpdatePropertyRequest;
use App\Http\Resources\ListingPricePointResource;
use App\Http\Resources\PropertyResource;
use App\Jobs\IndexEntityJob;
use App\Models\Property;
use App\Services\EntitySearchService;
use App\Services\ListingPriceHistoryService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PropertyController extends Controller
{
    public function __construct(
        private ListingPriceHistoryService $priceHistoryService,
    ) {}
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
        $validated = $request->validated();

        $property = Property::query()->create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]);

        if (isset($validated['listing_price'])) {
            $this->priceHistoryService->record(
                property: $property,
                amount: $validated['listing_price'],
                userId: $request->user()->id,
                source: 'manual',
            );
        }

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

        $validated = $request->validated();

        if (isset($validated['listing_price'])) {
            $this->priceHistoryService->handlePriceChange(
                property: $property,
                newPrice: $validated['listing_price'],
                userId: $request->user()->id,
                source: 'manual',
            );
        }

        $property->update($validated);
        IndexEntityJob::dispatch('property', $property->id);

        return new PropertyResource($property->fresh(['complex', 'suburb', 'estateAgent']));
    }

    public function destroy(Request $request, Property $property, EntitySearchService $searchService): \Illuminate\Http\JsonResponse
    {
        abort_if($property->user_id !== $request->user()->id, 403);
        $property->delete();
        $searchService->delete('property', $property->id);

        return response()->json(['message' => 'Deleted']);
    }

    public function priceHistory(Request $request, Property $property): AnonymousResourceCollection
    {
        abort_if($property->user_id !== $request->user()->id, 403);

        $history = $this->priceHistoryService->getPriceHistory($property);

        return ListingPricePointResource::collection($history);
    }
}
