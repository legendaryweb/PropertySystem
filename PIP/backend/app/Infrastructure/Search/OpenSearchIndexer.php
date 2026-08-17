<?php

namespace App\Infrastructure\Search;

use App\Contracts\SearchIndexerInterface;
use App\Models\BodyCorporate;
use App\Models\Complex;
use App\Models\Deal;
use App\Models\Developer;
use App\Models\Document;
use App\Models\EstateAgent;
use App\Models\Evidence;
use App\Models\Inspection;
use App\Models\KnowledgeFact;
use App\Models\ManagingAgent;
use App\Models\Municipality;
use App\Models\Observation;
use App\Models\Property;
use App\Models\Suburb;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenSearchIndexer implements SearchIndexerInterface
{
    /** @var array<string, class-string<Model>> */
    private const ENTITY_MAP = [
        'property' => Property::class,
        'complex' => Complex::class,
        'suburb' => Suburb::class,
        'municipality' => Municipality::class,
        'developer' => Developer::class,
        'managing_agent' => ManagingAgent::class,
        'body_corporate' => BodyCorporate::class,
        'estate_agent' => EstateAgent::class,
        'document' => Document::class,
        'evidence' => Evidence::class,
        'knowledge_fact' => KnowledgeFact::class,
        'observation' => Observation::class,
        'inspection' => Inspection::class,
        'deal' => Deal::class,
    ];

    public function indexEntity(string $entityType, int $entityId): void
    {
        $document = $this->buildDocument($entityType, $entityId);

        if ($document === null) {
            return;
        }

        $this->request('PUT', $this->documentPath($entityType, $entityId), $document);
    }

    public function deleteEntity(string $entityType, int $entityId): void
    {
        $this->request('DELETE', $this->documentPath($entityType, $entityId));
    }

    public function search(string $query, array $filters = [], int $limit = 20): array
    {
        $must = [];

        if ($query !== '') {
            $must[] = [
                'multi_match' => [
                    'query' => $query,
                    'fields' => ['title^3', 'body^2', 'entity_type', 'address', 'name'],
                ],
            ];
        }

        if (! empty($filters['entity_type'])) {
            $must[] = ['term' => ['entity_type' => $filters['entity_type']]];
        }

        $body = [
            'size' => $limit,
            'query' => empty($must) ? ['match_all' => new \stdClass] : ['bool' => ['must' => $must]],
        ];

        $response = $this->request('POST', '/'.$this->indexName().'/_search', $body);

        if ($response === null) {
            return $this->fallbackSearch($query, $filters, $limit);
        }

        return collect($response['hits']['hits'] ?? [])
            ->map(fn (array $hit) => array_merge(['_score' => $hit['_score'] ?? 0], $hit['_source'] ?? []))
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildDocument(string $entityType, int $entityId): ?array
    {
        $modelClass = self::ENTITY_MAP[$entityType] ?? null;

        if ($modelClass === null) {
            return null;
        }

        $model = $modelClass::query()->find($entityId);

        if ($model === null) {
            return null;
        }

        return match ($entityType) {
            'property' => $this->propertyDocument($model),
            'complex' => $this->genericDocument($entityType, $entityId, $model->name, $model->name),
            'suburb', 'municipality', 'developer', 'managing_agent', 'body_corporate', 'estate_agent' => $this->genericDocument($entityType, $entityId, $model->name, $model->name),
            'document' => $this->genericDocument($entityType, $entityId, $model->original_filename, json_encode($model->ocr_text ?? [])),
            'evidence' => $this->genericDocument($entityType, $entityId, $model->source, $model->source),
            'knowledge_fact' => $this->genericDocument($entityType, $entityId, $model->fact_key, json_encode($model->fact_value ?? [])),
            'observation' => $this->genericDocument($entityType, $entityId, $model->type?->value ?? 'observation', $model->content),
            'inspection' => $this->genericDocument($entityType, $entityId, $model->type, $model->findings ?? ''),
            'deal' => $this->genericDocument($entityType, $entityId, 'deal', 'property:'.$model->property_id),
            default => null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function propertyDocument(Property $property): array
    {
        $property->loadMissing(['complex', 'suburb']);

        return [
            'entity_type' => 'property',
            'entity_id' => $property->id,
            'title' => $property->address,
            'body' => $property->description ?? '',
            'address' => $property->address,
            'name' => $property->address,
            'suburb' => $property->suburb?->name,
            'complex_name' => $property->complex?->name,
            'bedrooms' => $property->bedrooms,
            'listing_price' => (float) ($property->listing_price ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function genericDocument(string $entityType, int $entityId, string $title, string $body): array
    {
        return [
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'title' => $title,
            'body' => $body,
            'name' => $title,
        ];
    }

    private function documentPath(string $entityType, int $entityId): string
    {
        return '/'.$this->indexName().'/_doc/'.$entityType.'-'.$entityId;
    }

    private function indexName(): string
    {
        return config('services.opensearch.index', 'pip_entities');
    }

    private function baseUrl(): string
    {
        $host = config('services.opensearch.host', 'localhost');
        $port = config('services.opensearch.port', 9200);
        $scheme = config('services.opensearch.scheme', 'http');

        return "{$scheme}://{$host}:{$port}";
    }

    /**
     * @return array<string, mixed>|null
     */
    private function request(string $method, string $path, ?array $body = null): ?array
    {
        try {
            $this->ensureIndex();

            $pending = Http::timeout(5)->baseUrl($this->baseUrl());

            $response = match ($method) {
                'GET' => $pending->get($path),
                'POST' => $pending->post($path, $body ?? []),
                'PUT' => $pending->put($path, $body ?? []),
                'DELETE' => $pending->delete($path),
                default => null,
            };

            if ($response === null || ! $response->successful()) {
                return null;
            }

            return $response->json();
        } catch (\Throwable $e) {
            Log::warning('OpenSearch request failed', ['path' => $path, 'error' => $e->getMessage()]);

            return null;
        }
    }

    private function ensureIndex(): void
    {
        $index = $this->indexName();

        try {
            $exists = Http::baseUrl($this->baseUrl())->head("/{$index}")->successful();

            if ($exists) {
                return;
            }

            Http::baseUrl($this->baseUrl())->put("/{$index}", [
                'mappings' => [
                    'properties' => [
                        'entity_type' => ['type' => 'keyword'],
                        'entity_id' => ['type' => 'integer'],
                        'title' => ['type' => 'text'],
                        'body' => ['type' => 'text'],
                        'address' => ['type' => 'text'],
                        'name' => ['type' => 'text'],
                        'suburb' => ['type' => 'keyword'],
                        'complex_name' => ['type' => 'text'],
                        'bedrooms' => ['type' => 'integer'],
                        'listing_price' => ['type' => 'float'],
                    ],
                ],
            ]);
        } catch (\Throwable $e) {
            Log::warning('OpenSearch index creation failed', ['error' => $e->getMessage()]);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fallbackSearch(string $query, array $filters, int $limit): array
    {
        $entityType = $filters['entity_type'] ?? 'property';

        if ($entityType !== 'property') {
            return [];
        }

        $builder = Property::query()->with(['complex', 'suburb']);

        if ($query !== '') {
            $builder->where(function ($q) use ($query) {
                $q->where('address', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%");
            });
        }

        return $builder->limit($limit)->get()->map(fn (Property $p) => [
            'entity_type' => 'property',
            'entity_id' => $p->id,
            'title' => $p->address,
            'address' => $p->address,
            'suburb' => $p->suburb?->name,
            'complex_name' => $p->complex?->name,
            'bedrooms' => $p->bedrooms,
            'listing_price' => (float) ($p->listing_price ?? 0),
        ])->all();
    }
}
