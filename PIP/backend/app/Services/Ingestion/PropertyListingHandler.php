<?php

namespace App\Services\Ingestion;

use App\Contracts\IngestionHandlerInterface;
use App\Domain\Knowledge\SourceType;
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
        $existing = $this->findExisting($payload, $userId);
        $property = $existing === null
            ? $this->createProperty($payload, $userId)
            : $this->updateProperty($existing, $payload);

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
            // handlePriceChange, not record: a re-ingest at an unchanged price must
            // not append a second point, whatever day it arrives on.
            $this->priceHistoryService->handlePriceChange(
                property: $property,
                newPrice: $property->listing_price,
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
            'deduplicated' => $existing !== null,
        ];
    }

    /**
     * Dedupe on the listing's own identifiers. Address is deliberately not used —
     * SA listing addresses are too inconsistent to match on safely
     * (deliverable E §2.2).
     *
     * @param  array<string, mixed>  $payload
     */
    private function findExisting(array $payload, int $userId): ?Property
    {
        $source = $payload['external_source'] ?? null;
        $externalId = $payload['external_id'] ?? null;

        if (blank($source) || blank($externalId)) {
            return null;
        }

        return Property::query()
            ->where('user_id', $userId)
            ->where('external_source', $source)
            ->where('external_id', $externalId)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function createProperty(array $payload, int $userId): Property
    {
        return Property::query()->create([
            'user_id' => $userId,
            ...$this->attributesFrom($payload),
            'address' => $payload['address'],
        ]);
    }

    /**
     * Only overwrite what the new listing actually asserts. A field absent from
     * the payload keeps its existing value rather than being nulled.
     *
     * @param  array<string, mixed>  $payload
     */
    private function updateProperty(Property $property, array $payload): Property
    {
        $attributes = array_filter(
            $this->attributesFrom($payload),
            static fn ($value) => $value !== null,
        );

        if (isset($payload['address'])) {
            $attributes['address'] = $payload['address'];
        }

        $property->fill($attributes)->save();

        return $property;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function attributesFrom(array $payload): array
    {
        $keys = [
            'complex_id', 'suburb_id', 'estate_agent_id',
            'erf_number', 'scheme_name', 'scheme_number', 'unit_number',
            'title_deed_number', 'external_source', 'external_id',
            'latitude', 'longitude', 'bedrooms', 'bathrooms',
            'listing_price', 'monthly_levies', 'monthly_rates',
            'description', 'metadata',
        ];

        $attributes = [];

        foreach ($keys as $key) {
            $attributes[$key] = $payload[$key] ?? null;
        }

        return $attributes;
    }
}
