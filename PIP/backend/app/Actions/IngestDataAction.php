<?php

namespace App\Actions;

use App\Services\Ingestion\IngestionPipeline;

class IngestDataAction
{
    public function __construct(
        private IngestionPipeline $ingestionPipeline,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function execute(string $type, array $payload, int $userId): array
    {
        return $this->ingestionPipeline->ingest($type, $payload, $userId);
    }
}
