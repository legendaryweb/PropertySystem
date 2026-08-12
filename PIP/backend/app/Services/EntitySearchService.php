<?php

namespace App\Services;

use App\Contracts\SearchIndexerInterface;

class EntitySearchService
{
    public function __construct(
        private SearchIndexerInterface $searchIndexer,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function search(string $query, array $filters = [], int $limit = 20): array
    {
        return $this->searchIndexer->search($query, $filters, $limit);
    }

    public function index(string $entityType, int $entityId): void
    {
        $this->searchIndexer->indexEntity($entityType, $entityId);
    }

    public function delete(string $entityType, int $entityId): void
    {
        $this->searchIndexer->deleteEntity($entityType, $entityId);
    }
}
