<?php

namespace Tests\Unit\Tax;

use App\Domain\Tax\AffectedCalculation;
use App\Domain\Tax\RuleChange;
use App\Domain\Tax\RuleChangeImpactEngine;
use App\Domain\Tax\RuleChangeImpactResult;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

/**
 * K §15 — the rule-change impact assessment: identify affected calculations by
 * row id, recalculate open years only, never rewrite completed years, and flag
 * retrospective effects for review.
 */
final class RuleChangeImpactEngineTest extends UnitTestCase
{
    #[Test]
    public function identifies_affected_calculations_by_the_superseded_row_id(): void
    {
        $result = (new RuleChangeImpactEngine)->assess(
            $this->change(retrospective: false),
            $this->calculations(),
        );

        $this->assertSame(['Loan 1', 'Loan 2'], $this->labels($result->affected));
        $this->assertSame(['Loan 1'], $this->labels($result->toRecalculate));
        $this->assertSame(['Loan 2'], $this->labels($result->protectedHistorical));
        $this->assertSame([], $this->labels($result->retrospectiveReview));
    }

    #[Test]
    public function a_retrospective_change_flags_completed_years_for_review_not_restatement(): void
    {
        $result = (new RuleChangeImpactEngine)->assess(
            $this->change(retrospective: true),
            $this->calculations(),
        );

        // Completed 2024/25 is protected from restatement AND flagged for review.
        $this->assertSame(['Loan 2'], $this->labels($result->protectedHistorical));
        $this->assertSame(['Loan 2'], $this->labels($result->retrospectiveReview));
        $this->assertSame(['Loan 1'], $this->labels($result->toRecalculate));
    }

    #[Test]
    public function produces_the_k_15_change_summary(): void
    {
        $result = (new RuleChangeImpactEngine)->assess(
            $this->change(retrospective: true),
            $this->calculations(),
        );

        $summary = $result->summary();

        $this->assertStringContainsString('Tax Rule Change Detected', $summary);
        $this->assertStringContainsString('Rule: Section 7C official interest rate', $summary);
        $this->assertStringContainsString('Previous: 7.75% → New: 8.00%', $summary);
        $this->assertStringContainsString('Effective: 2026-06-01', $summary);
        $this->assertStringContainsString('Affected calculations: Loan 1, Loan 2', $summary);
        $this->assertStringContainsString('Recalculated (open/future years): Loan 1', $summary);
        $this->assertStringContainsString('Flagged for review (retrospective effect, not restated): Loan 2', $summary);
    }

    #[Test]
    public function the_summary_includes_projected_tax_impact_when_supplied(): void
    {
        $engine = new RuleChangeImpactEngine;
        $base = $engine->assess($this->change(retrospective: false), $this->calculations());

        $withImpact = new RuleChangeImpactResult(
            change: $base->change,
            affected: $base->affected,
            toRecalculate: $base->toRecalculate,
            protectedHistorical: $base->protectedHistorical,
            retrospectiveReview: $base->retrospectiveReview,
            projectedTaxImpactCents: 12_345_678,
        );

        $this->assertStringContainsString('Projected tax impact: R123,456.78', $withImpact->summary());
    }

    #[Test]
    public function a_change_matching_no_calculation_affects_nothing(): void
    {
        $result = (new RuleChangeImpactEngine)->assess(
            $this->change(retrospective: false),
            [new AffectedCalculation('Unrelated', 'row-OTHER', '2026/27', false)],
        );

        $this->assertSame([], $result->affected);
        $this->assertSame([], $result->toRecalculate);
        $this->assertSame([], $result->protectedHistorical);
        $this->assertSame([], $result->retrospectiveReview);
        $this->assertStringContainsString('Affected calculations: none', $result->summary());
    }

    private function change(bool $retrospective): RuleChange
    {
        return new RuleChange(
            ruleId: 'SECTION_7C_OFFICIAL_RATE',
            ruleName: 'Section 7C official interest rate',
            oldRowId: 'row-775',
            newRowId: 'row-800',
            previousValue: '7.75%',
            newValue: '8.00%',
            effectiveFrom: new DateTimeImmutable('2026-06-01'),
            retrospective: $retrospective,
        );
    }

    /**
     * @return list<AffectedCalculation>
     */
    private function calculations(): array
    {
        return [
            new AffectedCalculation('Loan 1', 'row-775', '2026/27', false),
            new AffectedCalculation('Loan 2', 'row-775', '2024/25', true),
            new AffectedCalculation('Loan 3', 'row-OTHER', '2026/27', false),
        ];
    }

    /**
     * @param  list<AffectedCalculation>  $calculations
     * @return list<string>
     */
    private function labels(array $calculations): array
    {
        return array_map(
            static fn (AffectedCalculation $c): string => $c->label,
            $calculations,
        );
    }
}
