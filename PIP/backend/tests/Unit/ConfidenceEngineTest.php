<?php

namespace Tests\Unit;

use App\Domain\Confidence\ConfidenceEngine;
use App\Domain\Knowledge\VerificationStatus;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

class ConfidenceEngineTest extends UnitTestCase
{
    #[Test]
    public function it_maps_zero_evidence_to_unsupported(): void
    {
        $engine = new ConfidenceEngine;

        $result = $engine->calculate(
            confidence: 0.95,
            verificationStatus: VerificationStatus::Verified,
            sourceCount: 2,
            evidenceCount: 0,
        );

        $this->assertSame('unsupported', $result->presentationLevel);
    }

    #[Test]
    public function it_covers_all_five_presentation_levels(): void
    {
        $engine = new ConfidenceEngine;

        $cases = [
            [1.0, VerificationStatus::Verified, 3, 3, 'fact'],
            [0.7, VerificationStatus::Verified, 2, 1, 'likely'],
            [0.5, VerificationStatus::Verified, 1, 1, 'uncertain'],
            [0.3, VerificationStatus::Verified, 1, 1, 'speculative'],
            [0.9, VerificationStatus::Verified, 1, 0, 'unsupported'],
        ];

        foreach ($cases as [$confidence, $status, $sources, $evidence, $expected]) {
            $result = $engine->calculate($confidence, $status, $sources, $evidence);

            $this->assertSame(
                $expected,
                $result->presentationLevel,
                "confidence={$confidence} sources={$sources} evidence={$evidence}",
            );
        }
    }
}
