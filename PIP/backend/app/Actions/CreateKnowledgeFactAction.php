<?php

namespace App\Actions;

use App\Domain\Knowledge\VerificationStatus;
use App\Models\KnowledgeFact;
use App\Services\Knowledge\KnowledgeService;

class CreateKnowledgeFactAction
{
    public function __construct(
        private KnowledgeService $knowledgeService,
    ) {}

    /**
     * @param  array<string, mixed>  $factValue
     * @param  array<int, int>  $evidenceIds
     */
    public function execute(
        int $userId,
        string $entityType,
        int $entityId,
        string $factKey,
        array $factValue,
        array $evidenceIds,
        float $confidence = 0.5,
        ?string $verificationStatus = null,
    ): KnowledgeFact {
        return $this->knowledgeService->createFact(
            userId: $userId,
            entityType: $entityType,
            entityId: $entityId,
            factKey: $factKey,
            factValue: $factValue,
            evidenceIds: $evidenceIds,
            confidence: $confidence,
            status: $verificationStatus
                ? VerificationStatus::from($verificationStatus)
                : VerificationStatus::Unverified,
        );
    }
}
