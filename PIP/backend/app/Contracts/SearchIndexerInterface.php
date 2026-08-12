<?php

namespace App\Contracts;

interface SearchIndexerInterface
{
    public function indexEntity(string $entityType, int $entityId): void;

    public function deleteEntity(string $entityType, int $entityId): void;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function search(string $query, array $filters = [], int $limit = 20): array;
}
