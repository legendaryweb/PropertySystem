<?php

namespace App\Services;

use App\Domain\Knowledge\TimelineEventType;
use App\Models\ListingPricePoint;
use App\Models\Property;
use App\Services\Knowledge\TimelineService;

class PriceHistoryService
{
    public function __construct(
        private TimelineService $timelineService,
    ) {}

    public function recordPricePoint(
        Property $property,
        string|float $amount,
        ?int $userId = null,
        ?string $source = null,
    ): ListingPricePoint {
        $pricePoint = ListingPricePoint::query()->create([
            'property_id' => $property->id,
            'amount' => $amount,
            'currency' => 'ZAR',
            'recorded_at' => now(),
            'source' => $source,
            'created_by' => $userId,
        ]);

        $this->createTimelineEventForPrice($property, $amount, $userId);

        return $pricePoint;
    }

    public function handlePriceChange(
        Property $property,
        string|float|null $newPrice,
        ?int $userId = null,
        ?string $source = null,
    ): ?ListingPricePoint {
        if ($newPrice === null) {
            return null;
        }

        $latestPrice = $this->getLatestPrice($property);

        if ($latestPrice === null || bccomp((string) $newPrice, (string) $latestPrice->amount, 2) !== 0) {
            return $this->recordPricePoint($property, $newPrice, $userId, $source);
        }

        return null;
    }

    public function getLatestPrice(Property $property): ?ListingPricePoint
    {
        return ListingPricePoint::query()
            ->where('property_id', $property->id)
            ->orderByDesc('recorded_at')
            ->first();
    }

    public function getPriceHistory(Property $property)
    {
        return ListingPricePoint::query()
            ->where('property_id', $property->id)
            ->orderBy('recorded_at')
            ->get();
    }

    private function createTimelineEventForPrice(
        Property $property,
        string|float $amount,
        ?int $userId = null,
    ): void {
        $latestPrice = ListingPricePoint::query()
            ->where('property_id', $property->id)
            ->where('amount', '!=', $amount)
            ->orderByDesc('recorded_at')
            ->first();

        if ($latestPrice === null) {
            $eventType = TimelineEventType::PropertyListed;
        } elseif (bccomp((string) $amount, (string) $latestPrice->amount, 2) < 0) {
            $eventType = TimelineEventType::PriceReduced;
        } else {
            $eventType = TimelineEventType::PriceIncreased;
        }

        $payload = [
            'amount' => $amount,
            'currency' => 'ZAR',
        ];

        if ($latestPrice !== null) {
            $payload['previous_amount'] = $latestPrice->amount;
        }

        $this->timelineService->append(
            entityType: 'property',
            entityId: $property->id,
            eventType: $eventType,
            payload: $payload,
            createdBy: $userId,
        );
    }
}
