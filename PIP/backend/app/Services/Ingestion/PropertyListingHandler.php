<?php

namespace App\Services\Ingestion;

use App\Contracts\IngestionHandlerInterface;
use App\Domain\Knowledge\SourceType;
use App\Domain\Knowledge\TimelineEventType;
use App\Models\Property;
use App\Services\Ai\AiDecisionPipeline;
use App\Services\Knowledge\EvidenceService;
use App\Services\Knowledge\TimelineService;
use App\Services\ListingPriceHistoryService;

class PropertyListingHandler implements IngestionHandlerInterface
{
    public function __construct(
        private EvidenceService $evidenceService,
        private TimelineService $timelineService,
        private AiDecisionPipeline $aiPipeline,
        private ListingPriceHistoryService $priceHistoryService,
    ) {}

    public function supports(string $type): bool
    {
        return $type === 'property_listing';
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function handle(array $payload, int $userId): array
    {
        $property = Property::query()->create([
            'user_id' => $userId,
            'complex_id' => $payload['complex_id'] ?? null,
            'suburb_id' => $payload['suburb_id'] ?? null,
            'estate_agent_id' => $payload['estate_agent_id'] ?? null,
            'address' => $payload['address'],
            'latitude' => $payload['latitude'] ?? null,
            'longitude' => $payload['longitude'] ?? null,
            'bedrooms' => $payload['bedrooms'] ?? null,
            'bathrooms' => $payload['bathrooms'] ?? null,
            'listing_price' => $payload['listing_price'] ?? null,
            'monthly_levies' => $payload['monthly_levies'] ?? null,
            'monthly_rates' => $payload['monthly_rates'] ?? null,
            'description' => $payload['description'] ?? null,
            'metadata' => $payload['metadata'] ?? null,
        ]);

        $evidence = $this->evidenceService->create($userId, [
            'source' => $payload['source'] ?? 'Property listing',
            'source_type' => SourceType::Listing,
            'url' => $payload['url'] ?? null,
            'entity_type' => 'property',
            'entity_id' => $property->id,
            'confidence' => 0.7,
        ]);

        if (empty($property->listing_price) && ! empty($payload['description'])) {
            $extracted = $this->aiPipeline->run('extract_listing_price', [
                'raw_text' => $payload['description'],
            ], userId: $userId);

            if (isset($extracted->data['listing_price'])) {
                $property->update(['listing_price' => $extracted->data['listing_price']]);
            }
        }

        if ($property->listing_price !== null) {
            $this->priceHistoryService->record(
                property: $property,
                amount: $property->listing_price,
                userId: $userId,
                source: 'ingestion',
                evidenceId: $evidence->id,
            );
        }

        return [
            'type' => 'property_listing',
            'property_id' => $property->id,
            'evidence_id' => $evidence->id,
            'entity_type' => 'property',
            'entity_id' => $property->id,
        ];
    }
}
