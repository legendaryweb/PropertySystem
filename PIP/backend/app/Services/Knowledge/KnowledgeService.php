<?php

namespace App\Services\Knowledge;

use App\Domain\Knowledge\TimelineEventType;
use App\Domain\Knowledge\VerificationStatus;
use App\Models\Evidence;
use App\Models\KnowledgeFact;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class KnowledgeService
{
    public function __construct(
        private TimelineService $timelineService,
    ) {}

    /**
     * @param  array<int, int>  $evidenceIds
     * @param  array<string, mixed>  $factValue
     */
    public function createFact(
        int $userId,
        string $entityType,
        int $entityId,
        string $factKey,
        array $factValue,
        array $evidenceIds,
        float $confidence = 0.5,
        VerificationStatus $status = VerificationStatus::Unverified,
    ): KnowledgeFact {
        if (empty($evidenceIds)) {
            throw new InvalidArgumentException('At least one evidence record is required to create a knowledge fact.');
        }

        $evidence = Evidence::query()
            ->where('user_id', $userId)
            ->whereIn('id', $evidenceIds)
            ->get();

        if ($evidence->count() !== count($evidenceIds)) {
            throw new InvalidArgumentException('One or more evidence records were not found.');
        }

        return DB::transaction(function () use ($userId, $entityType, $entityId, $factKey, $factValue, $evidence, $confidence, $status) {
            $existing = KnowledgeFact::query()
                ->where('entity_type', $entityType)
                ->where('entity_id', $entityId)
                ->where('fact_key', $factKey)
                ->whereDoesntHave('supersededBy')
                ->latest('id')
                ->first();

            if ($existing !== null) {
                return $this->supersede($existing, $userId, $factValue, $evidence, $confidence, $status);
            }

            $fact = KnowledgeFact::query()->create([
                'user_id' => $userId,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'fact_key' => $factKey,
                'fact_value' => $factValue,
                'confidence' => $confidence,
                'verification_status' => $status,
                'source_count' => $evidence->pluck('source')->unique()->count(),
                'evidence_count' => $evidence->count(),
                'last_verified_at' => $evidence->where('verified', true)->max('verified_date'),
            ]);

            $fact->evidence()->sync($evidence->pluck('id'));

            $this->timelineService->append(
                entityType: $entityType,
                entityId: $entityId,
                eventType: TimelineEventType::FactCreated,
                payload: ['fact_id' => $fact->id, 'fact_key' => $factKey],
                createdBy: $userId,
            );

            return $fact->load('evidence');
        });
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Evidence>  $evidence
     * @param  array<string, mixed>  $factValue
     */
    private function supersede(
        KnowledgeFact $existing,
        int $userId,
        array $factValue,
        $evidence,
        float $confidence,
        VerificationStatus $status,
    ): KnowledgeFact {
        $existing->update(['verification_status' => VerificationStatus::Superseded]);

        $fact = KnowledgeFact::query()->create([
            'user_id' => $userId,
            'entity_type' => $existing->entity_type,
            'entity_id' => $existing->entity_id,
            'fact_key' => $existing->fact_key,
            'fact_value' => $factValue,
            'confidence' => $confidence,
            'verification_status' => $status,
            'source_count' => $evidence->pluck('source')->unique()->count(),
            'evidence_count' => $evidence->count(),
            'last_verified_at' => $evidence->where('verified', true)->max('verified_date'),
            'supersedes_id' => $existing->id,
        ]);

        $fact->evidence()->sync($evidence->pluck('id'));

        $this->timelineService->append(
            entityType: $existing->entity_type,
            entityId: $existing->entity_id,
            eventType: TimelineEventType::FactSuperseded,
            payload: ['fact_id' => $fact->id, 'supersedes_id' => $existing->id],
            createdBy: $userId,
        );

        return $fact->load('evidence');
    }

    public function queryFacts(
        int $userId,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $factKey = null,
        ?float $minConfidence = null,
    ) {
        return KnowledgeFact::query()
            ->where('user_id', $userId)
            ->when($entityType, fn ($q) => $q->where('entity_type', $entityType))
            ->when($entityId, fn ($q) => $q->where('entity_id', $entityId))
            ->when($factKey, fn ($q) => $q->where('fact_key', $factKey))
            ->when($minConfidence !== null, fn ($q) => $q->where('confidence', '>=', $minConfidence))
            ->whereDoesntHave('supersededBy')
            ->with('evidence')
            ->latest('id')
            ->get();
    }
}
