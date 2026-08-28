<?php

namespace Tests\Unit\Strategy;

use App\Domain\Strategy\StrategyRule;
use App\Domain\Strategy\StrategyRuleEngine;
use App\Domain\Strategy\StrategyRuleKey;
use App\Domain\Strategy\StrategyStatus;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class StrategyRuleEngineTest extends UnitTestCase
{
    #[Test]
    public function a_missing_actual_is_requires_review_not_a_silent_healthy(): void
    {
        $evals = (new StrategyRuleEngine)->evaluate([], [
            new StrategyRule('r1', StrategyRuleKey::MaximumLtv, 7_000, 500),
        ]);

        $this->assertSame(StrategyStatus::RequiresReview, $evals[0]->status);
        $this->assertStringContainsString('missing actual', $evals[0]->wording);
    }

    #[Test]
    public function ltv_above_maximum_is_warning_and_names_the_threshold(): void
    {
        $evals = (new StrategyRuleEngine)->evaluate(
            [StrategyRuleKey::MaximumLtv->value => 8_000],
            [new StrategyRule('r1', StrategyRuleKey::MaximumLtv, 7_000, 500)],
        );

        $this->assertSame(StrategyStatus::Warning, $evals[0]->status);
        $this->assertSame(7_000, $evals[0]->threshold);
        $this->assertSame(8_000, $evals[0]->actual);
    }
}
