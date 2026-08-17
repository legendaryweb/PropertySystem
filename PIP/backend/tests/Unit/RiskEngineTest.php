<?php

namespace Tests\Unit;

use App\Domain\Risk\RiskCategory;
use App\Domain\Risk\RiskEngine;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

class RiskEngineTest extends UnitTestCase
{
    #[Test]
    public function it_scores_all_eight_risk_categories(): void
    {
        $engine = new RiskEngine;

        $scores = [];
        foreach (RiskCategory::cases() as $category) {
            $scores[$category->value] = 40.0;
        }

        $result = $engine->calculate($scores, confidence: 0.8);

        $this->assertCount(8, $result->factors);
        $this->assertEqualsWithDelta(40.0, $result->score, 0.01);
        $this->assertEqualsWithDelta(0.8, $result->confidence, 0.01);
    }

    #[Test]
    public function it_weights_high_financial_risk(): void
    {
        $engine = new RiskEngine;

        $result = $engine->calculate([
            'financial' => 90,
            'legal' => 20,
            'structural' => 20,
            'municipal' => 20,
            'rental' => 20,
            'body_corporate' => 20,
            'environmental' => 20,
            'market' => 20,
        ]);

        $this->assertGreaterThan(30, $result->score);
    }
}
