<?php

namespace App\Services\Ingestion;

use App\Contracts\IngestionHandlerInterface;
use App\Domain\Knowledge\ServiceIngestPolicy;
use App\Domain\Knowledge\SourceType;
use App\Domain\Knowledge\VerificationStatus;
use App\Models\Property;
use App\Models\User;
use App\Services\Ai\AiDecisionPipeline;
use App\Services\Geocoding\GeocodingService;
use App\Services\Knowledge\EvidenceService;
use App\Services\Knowledge\KnowledgeService;
use App\Services\Knowledge\TimelineService;
use App\Services\ListingPriceHistoryService;

class PropertyListingHandler implements IngestionHandlerInterface
{
    public function __construct(
        private EvidenceService $evidenceService,
        private TimelineService $timelineService,
        private AiDecisionPipeline $aiPipeline,
        private ListingPriceHistoryService $priceHistoryService,
        private GeocodingService $geocodingService,
        private KnowledgeService $knowledgeService,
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
        $policy = new ServiceIngestPolicy(User::query()->whereKey($userId)->value('email'));

        $existing = $this->findExisting($payload);
        $property = $existing === null
            ? $this->createProperty($payload, $userId, $policy)
            : $this->updateProperty($existing, $payload, $policy);

        $evidence = $this->evidenceService->create($userId, [
            'source' => $payload['source'] ?? ($policy->isHermes() ? 'Hermes' : 'Property listing'),
            'source_type' => $policy->evidenceSourceType(SourceType::Listing),
            'url' => $payload['url'] ?? null,
            'entity_type' => 'property',
            'entity_id' => $property->id,
            'confidence' => 0.7,
            'checksum' => hash('sha256', (string) json_encode($payload)),
        ]);

        if ($policy->mayWritePropertyFields() && empty($property->listing_price) && ! empty($payload['description'])) {
            $extracted = $this->aiPipeline->run('extract_listing_price', [
                'raw_text' => $payload['description'],
            ], userId: $userId);

            if (isset($extracted->data['listing_price'])) {
                $property->update(['listing_price' => $extracted->data['listing_price']]);
            }
        }

        if ($policy->mayWritePropertyFields() && $property->listing_price !== null) {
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

        $result = [
            'type' => 'property_listing',
            'property_id' => $property->id,
            'evidence_id' => $evidence->id,
            'entity_type' => 'property',
            'entity_id' => $property->id,
            'deduplicated' => $existing !== null,
        ];

        if ($policy->isHermes()) {
            $hasPrice = array_key_exists('listing_price', $payload) && $payload['listing_price'] !== null;
            $fact = $this->knowledgeService->createFact(
                userId: $userId,
                entityType: 'property',
                entityId: $property->id,
                factKey: $hasPrice ? 'listing_price' : 'listing',
                factValue: $hasPrice
                    ? ['amount' => $payload['listing_price']]
                    : ['address' => $payload['address'] ?? null],
                evidenceIds: [$evidence->id],
                confidence: 0.5,
                status: VerificationStatus::Unverified,
            );
            $result['fact_id'] = $fact->id;
            $result['verification_status'] = VerificationStatus::Unverified->value;
        }

        return $result;
    }

    /**
     * Dedupe on the listing's own identifiers. Address is deliberately not used —
     * SA listing addresses are too inconsistent to match on safely
     * (deliverable E §2.2).
     *
     * @param  array<string, mixed>  $payload
     */
    private function findExisting(array $payload): ?Property
    {
        $source = $payload['external_source'] ?? null;
        $externalId = $payload['external_id'] ?? null;

        if (blank($source) || blank($externalId)) {
            return null;
        }

        return Property::query()
            ->where('external_source', $source)
            ->where('external_id', $externalId)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function createProperty(array $payload, int $userId, ServiceIngestPolicy $policy): Property
    {
        $attributes = $this->attributesFrom($payload, $policy);
        $coordinates = $this->geocodingService->coordinates(
            $payload['address'],
            $attributes['latitude'],
            $attributes['longitude'],
        );
        $attributes['latitude'] = $coordinates['latitude'];
        $attributes['longitude'] = $coordinates['longitude'];

        return Property::query()->create([
            'user_id' => $userId,
            ...$attributes,
            'address' => $payload['address'],
        ]);
    }

    /**
     * Only overwrite what the new listing actually asserts. A field absent from
     * the payload keeps its existing value rather than being nulled.
     *
     * @param  array<string, mixed>  $payload
     */
    private function updateProperty(Property $property, array $payload, ServiceIngestPolicy $policy): Property
    {
        $attributes = array_filter(
            $this->attributesFrom($payload, $policy),
            static fn ($value) => $value !== null,
        );

        if (isset($payload['address'])) {
            $attributes['address'] = $payload['address'];
        }

        $coordinates = $this->geocodingService->coordinates(
            $payload['address'] ?? $property->address,
            $attributes['latitude'] ?? $property->latitude,
            $attributes['longitude'] ?? $property->longitude,
        );

        if ($coordinates['latitude'] !== null && $coordinates['longitude'] !== null) {
            $attributes['latitude'] = $coordinates['latitude'];
            $attributes['longitude'] = $coordinates['longitude'];
        }

        $property->fill($attributes)->save();

        return $property;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function attributesFrom(array $payload, ServiceIngestPolicy $policy): array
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

        if (! $policy->mayWritePropertyFields()) {
            unset($attributes['listing_price']);
        }

        return $attributes;
    }
}
