<?php

namespace Tests\Unit;

use App\Domain\Investment\InvestmentEngine;
use App\Domain\Investment\InvestmentInputs;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

class InvestmentEngineTest extends UnitTestCase
{
    #[Test]
    public function it_calculates_weighted_investment_score(): void
    {
        $engine = new InvestmentEngine;

        $result = $engine->calculate(new InvestmentInputs(
            netYield: 8.0,
            grossYield: 9.5,
            monthlyCashFlow: 2_000,
            riskScore: 30,
            locationScore: 80,
            growthPotential: 70,
            liquidityScore: 60,
            confidence: 0.9,
        ));

        $this->assertGreaterThan(50, $result->score);
        $this->assertArrayHasKey('yield', $result->breakdown);
        $this->assertArrayHasKey('risk_adjusted', $result->breakdown);
    }

    #[Test]
    public function it_penalizes_high_risk_properties(): void
    {
        $engine = new InvestmentEngine;

        $lowRisk = $engine->calculate(new InvestmentInputs(
            netYield: 8.0,
            grossYield: 9.5,
            monthlyCashFlow: 1_500,
            riskScore: 20,
        ));

        $highRisk = $engine->calculate(new InvestmentInputs(
            netYield: 8.0,
            grossYield: 9.5,
            monthlyCashFlow: 1_500,
            riskScore: 80,
        ));

        $this->assertGreaterThan($highRisk->score, $lowRisk->score);
    }
}
