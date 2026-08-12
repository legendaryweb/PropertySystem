<?php

namespace App\Services\Ingestion;

use App\Contracts\IngestionHandlerInterface;
use App\Domain\Knowledge\ObservationType;
use App\Domain\Knowledge\SourceType;
use App\Services\Knowledge\EvidenceService;
use App\Services\Knowledge\ObservationService;

class ManualNoteHandler implements IngestionHandlerInterface
{
    public function __construct(
        private ObservationService $observationService,
        private EvidenceService $evidenceService,
    ) {}

    public function supports(string $type): bool
    {
        return $type === 'manual_note';
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function handle(array $payload, int $userId): array
    {
        $evidence = $this->evidenceService->create($userId, [
            'source' => $payload['source'] ?? 'Manual note',
            'source_type' => SourceType::Manual,
            'entity_type' => $payload['entity_type'],
            'entity_id' => $payload['entity_id'],
            'confidence' => $payload['confidence'] ?? 0.6,
            'checksum' => hash('sha256', $payload['content'] ?? ''),
        ]);

        $observation = $this->observationService->create($userId, [
            'type' => ObservationType::Other,
            'content' => $payload['content'],
            'entity_type' => $payload['entity_type'],
            'entity_id' => $payload['entity_id'],
            'observed_at' => $payload['observed_at'] ?? now(),
        ]);

        return [
            'type' => 'manual_note',
            'evidence_id' => $evidence->id,
            'observation_id' => $observation->id,
            'entity_type' => $payload['entity_type'],
            'entity_id' => $payload['entity_id'],
        ];
    }
}
