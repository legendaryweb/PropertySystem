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
use App\Services\Geocoding\GeocodingService;
use App\Services\ListingPriceHistoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class PropertyController extends Controller
{
    public function __construct(
        private ListingPriceHistoryService $priceHistoryService,
        private GeocodingService $geocodingService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Property::query()
            ->with(['complex', 'suburb', 'estateAgent']);

        $near = $this->parseNear($request->query('near'));
        if ($near !== null) {
            $query->withinRadius($near['latitude'], $near['longitude'], $near['kilometers']);
        }

        return PropertyResource::collection($this->paginateOrAll($query->latest(), $request));
    }

    public function store(StorePropertyRequest $request): PropertyResource
    {
        $validated = $request->validated();

        $coordinates = $this->geocodingService->coordinates(
            $validated['address'],
            $validated['latitude'] ?? null,
            $validated['longitude'] ?? null,
        );

        $property = Property::query()->create([
            ...$validated,
            'latitude' => $coordinates['latitude'],
            'longitude' => $coordinates['longitude'],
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
        return new PropertyResource($property->load(['complex', 'suburb', 'estateAgent']));
    }

    public function update(UpdatePropertyRequest $request, Property $property): PropertyResource
    {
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

    public function destroy(Request $request, Property $property, EntitySearchService $searchService): JsonResponse
    {
        $property->delete();
        $searchService->delete('property', $property->id);

        return response()->json(['message' => 'Deleted']);
    }

    public function priceHistory(Request $request, Property $property): AnonymousResourceCollection
    {
        $history = $this->priceHistoryService->getPriceHistory($property);

        return ListingPricePointResource::collection($history);
    }

    /**
     * Parse the `near=latitude,longitude,kilometres` query parameter.
     *
     * @return array{latitude: float, longitude: float, kilometers: float}|null
     */
    private function parseNear(mixed $near): ?array
    {
        if ($near === null || trim((string) $near) === '') {
            return null;
        }

        $parts = array_map('trim', explode(',', (string) $near));

        if (count($parts) !== 3 || ! is_numeric($parts[0]) || ! is_numeric($parts[1]) || ! is_numeric($parts[2])) {
            throw ValidationException::withMessages([
                'near' => 'The near parameter must be "latitude,longitude,kilometres".',
            ]);
        }

        $latitude = (float) $parts[0];
        $longitude = (float) $parts[1];
        $kilometers = (float) $parts[2];

        if ($latitude < -90 || $latitude > 90) {
            throw ValidationException::withMessages(['near' => 'Latitude must be between -90 and 90.']);
        }

        if ($longitude < -180 || $longitude > 180) {
            throw ValidationException::withMessages(['near' => 'Longitude must be between -180 and 180.']);
        }

        if ($kilometers <= 0) {
            throw ValidationException::withMessages(['near' => 'The radius must be greater than zero.']);
        }

        return ['latitude' => $latitude, 'longitude' => $longitude, 'kilometers' => $kilometers];
    }
}
