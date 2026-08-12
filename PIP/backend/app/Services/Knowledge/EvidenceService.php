<?php

namespace App\Services\Knowledge;

use App\Domain\Knowledge\SourceType;
use App\Models\Evidence;

class EvidenceService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(int $userId, array $data): Evidence
    {
        return Evidence::query()->create([
            'user_id' => $userId,
            'source' => $data['source'],
            'source_type' => $data['source_type'] instanceof SourceType
                ? $data['source_type']
                : SourceType::from($data['source_type']),
            'document_id' => $data['document_id'] ?? null,
            'url' => $data['url'] ?? null,
            'captured_date' => $data['captured_date'] ?? now()->toDateString(),
            'verified_date' => $data['verified_date'] ?? null,
            'confidence' => $data['confidence'] ?? 0.5,
            'verified' => $data['verified'] ?? false,
            'checksum' => $data['checksum'] ?? null,
            'entity_type' => $data['entity_type'],
            'entity_id' => $data['entity_id'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Evidence $evidence, array $data): Evidence
    {
        $evidence->update(collect($data)->only([
            'source',
            'source_type',
            'document_id',
            'url',
            'captured_date',
            'verified_date',
            'confidence',
            'verified',
            'checksum',
            'entity_type',
            'entity_id',
        ])->toArray());

        return $evidence->fresh();
    }
}
