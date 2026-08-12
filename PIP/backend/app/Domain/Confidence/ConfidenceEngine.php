<?php

namespace App\Domain\Confidence;

use App\Domain\Knowledge\VerificationStatus;

class ConfidenceEngine
{
    public const VERSION = '1.0.0';

    public function calculate(
        float $confidence,
        VerificationStatus $verificationStatus,
        int $sourceCount,
        int $evidenceCount,
        ?\DateTimeInterface $lastVerifiedAt = null,
    ): ConfidenceResult {
        $adjustedConfidence = $this->adjustConfidence(
            $confidence,
            $verificationStatus,
            $sourceCount,
            $evidenceCount,
            $lastVerifiedAt,
        );

        return new ConfidenceResult(
            confidence: $adjustedConfidence,
            verificationStatus: $verificationStatus->value,
            sourceCount: $sourceCount,
            evidenceCount: $evidenceCount,
            lastVerifiedAt: $lastVerifiedAt?->format(\DateTimeInterface::ATOM),
            presentationLevel: $this->presentationLevel($adjustedConfidence, $evidenceCount),
        );
    }

    private function adjustConfidence(
        float $confidence,
        VerificationStatus $status,
        int $sourceCount,
        int $evidenceCount,
        ?\DateTimeInterface $lastVerifiedAt,
    ): float {
        $adjusted = $confidence;

        if ($evidenceCount === 0) {
            $adjusted *= 0.5;
        } elseif ($evidenceCount >= 3) {
            $adjusted = min(1.0, $adjusted + 0.1);
        }

        if ($sourceCount >= 2) {
            $adjusted = min(1.0, $adjusted + 0.05 * min($sourceCount - 1, 3));
        }

        $adjusted *= match ($status) {
            VerificationStatus::Verified => 1.0,
            VerificationStatus::Pending => 0.85,
            VerificationStatus::Unverified => 0.7,
            VerificationStatus::Disputed => 0.5,
            VerificationStatus::Superseded => 0.3,
        };

        if ($lastVerifiedAt !== null) {
            $daysSince = (new \DateTimeImmutable)->diff($lastVerifiedAt)->days;
            if ($daysSince > 365) {
                $adjusted *= 0.9;
            }
        }

        return round(max(0, min(1, $adjusted)), 4);
    }

    private function presentationLevel(float $confidence, int $evidenceCount): string
    {
        if ($evidenceCount === 0) {
            return 'unsupported';
        }

        if ($confidence >= 0.85) {
            return 'fact';
        }

        if ($confidence >= 0.6) {
            return 'likely';
        }

        if ($confidence >= 0.4) {
            return 'uncertain';
        }

        return 'speculative';
    }
}
