<?php

namespace App\Domain\Confidence;

final readonly class ConfidenceResult
{
    public function __construct(
        public float $confidence,
        public string $verificationStatus,
        public int $sourceCount,
        public int $evidenceCount,
        public ?string $lastVerifiedAt,
        public string $presentationLevel,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'confidence' => round($this->confidence, 4),
            'verification_status' => $this->verificationStatus,
            'source_count' => $this->sourceCount,
            'evidence_count' => $this->evidenceCount,
            'last_verified_at' => $this->lastVerifiedAt,
            'presentation_level' => $this->presentationLevel,
        ];
    }
}
