<?php

namespace App\Services\Knowledge;

use App\Domain\Confidence\ConfidenceEngine;
use App\Domain\Confidence\ConfidenceResult;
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
        private ConfidenceEngine $confidenceEngine,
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

            $confidenceResult = $this->computeConfidence($confidence, $status, $evidence);

            $fact = KnowledgeFact::query()->create([
                'user_id' => $userId,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'fact_key' => $factKey,
                'fact_value' => $factValue,
                'confidence' => $confidenceResult->confidence,
                'verification_status' => $status,
                'presentation_level' => $confidenceResult->presentationLevel,
                'source_count' => $confidenceResult->sourceCount,
                'evidence_count' => $confidenceResult->evidenceCount,
                'last_verified_at' => $confidenceResult->lastVerifiedAt,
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

        $confidenceResult = $this->computeConfidence($confidence, $status, $evidence);

        $fact = KnowledgeFact::query()->create([
            'user_id' => $userId,
            'entity_type' => $existing->entity_type,
            'entity_id' => $existing->entity_id,
            'fact_key' => $existing->fact_key,
            'fact_value' => $factValue,
            'confidence' => $confidenceResult->confidence,
            'verification_status' => $status,
            'presentation_level' => $confidenceResult->presentationLevel,
            'source_count' => $confidenceResult->sourceCount,
            'evidence_count' => $confidenceResult->evidenceCount,
            'last_verified_at' => $confidenceResult->lastVerifiedAt,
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

    /**
     * @param  \Illuminate\Support\Collection<int, Evidence>  $evidence
     */
    private function computeConfidence(
        float $confidence,
        VerificationStatus $status,
        $evidence,
    ): ConfidenceResult {
        return $this->confidenceEngine->calculate(
            confidence: $confidence,
            verificationStatus: $status,
            sourceCount: $evidence->pluck('source')->unique()->count(),
            evidenceCount: $evidence->count(),
            lastVerifiedAt: $this->resolveLastVerifiedAt($evidence),
        );
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Evidence>  $evidence
     */
    private function resolveLastVerifiedAt($evidence): ?\DateTimeInterface
    {
        $value = $evidence->where('verified', true)->max('verified_date');

        if ($value === null) {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value;
        }

        return new \DateTimeImmutable((string) $value);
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
