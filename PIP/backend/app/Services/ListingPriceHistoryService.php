<?php

namespace App\Services;

use App\Domain\Knowledge\TimelineEventType;
use App\Models\ListingPricePoint;
use App\Models\Property;
use App\Services\Knowledge\TimelineService;

class ListingPriceHistoryService
{
    public function __construct(
        private TimelineService $timelineService,
    ) {}

    public function record(
        Property $property,
        string|float $amount,
        int $userId,
        ?string $source = null,
        ?int $evidenceId = null,
        ?array $metadata = null,
    ): ?ListingPricePoint {
        $latestPrice = $this->getLatestPrice($property);
        $previousAmount = $latestPrice?->amount;

        if ($this->shouldSkipDuplicate($property, $amount, $source)) {
            return null;
        }

        $pricePoint = ListingPricePoint::query()->create([
            'property_id' => $property->id,
            'user_id' => $userId,
            'amount' => $amount,
            'currency' => 'ZAR',
            'observed_at' => now(),
            'source' => $source,
            'evidence_id' => $evidenceId,
            'previous_amount' => $previousAmount,
            'metadata' => $metadata,
        ]);

        $this->createTimelineEvent($property, $pricePoint, $previousAmount, $userId, $evidenceId);

        return $pricePoint;
    }

    public function handlePriceChange(
        Property $property,
        string|float|null $newPrice,
        int $userId,
        ?string $source = null,
        ?int $evidenceId = null,
    ): ?ListingPricePoint {
        if ($newPrice === null) {
            return null;
        }

        $latestPrice = $this->getLatestPrice($property);

        if ($latestPrice === null || bccomp((string) $newPrice, (string) $latestPrice->amount, 2) !== 0) {
            return $this->record($property, $newPrice, $userId, $source, $evidenceId);
        }

        return null;
    }

    public function getLatestPrice(Property $property): ?ListingPricePoint
    {
        return ListingPricePoint::query()
            ->where('property_id', $property->id)
            ->orderByDesc('observed_at')
            ->first();
    }

    public function getPriceHistory(Property $property)
    {
        return ListingPricePoint::query()
            ->where('property_id', $property->id)
            ->orderBy('observed_at')
            ->get();
    }

    private function shouldSkipDuplicate(
        Property $property,
        string|float $amount,
        ?string $source,
    ): bool {
        if ($source === null) {
            return false;
        }

        $existing = ListingPricePoint::query()
            ->where('property_id', $property->id)
            ->where('amount', $amount)
            ->where('source', $source)
            ->whereDate('observed_at', now()->toDateString())
            ->exists();

        return $existing;
    }

    private function createTimelineEvent(
        Property $property,
        ListingPricePoint $pricePoint,
        ?string $previousAmount,
        int $userId,
        ?int $evidenceId,
    ): void {
        if ($previousAmount === null) {
            $eventType = TimelineEventType::PropertyListed;
        } elseif (bccomp((string) $pricePoint->amount, (string) $previousAmount, 2) < 0) {
            $eventType = TimelineEventType::PriceReduced;
        } else {
            $eventType = TimelineEventType::PriceIncreased;
        }

        $payload = [
            'listing_price' => $pricePoint->amount,
            'price_point_id' => $pricePoint->id,
        ];

        if ($previousAmount !== null) {
            $payload['previous_listing_price'] = $previousAmount;
        }

        if ($evidenceId !== null) {
            $payload['evidence_id'] = $evidenceId;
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
