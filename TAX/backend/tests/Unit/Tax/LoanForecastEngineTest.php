<?php

namespace Tests\Unit\Tax;

use App\Domain\Tax\LoanForecastEngine;
use App\Domain\Tax\LoanMovement;
use App\Domain\Tax\LoanMovementType;
use App\Domain\Tax\LoanTerm;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

/**
 * K §11 — loan forecasting. Exact integer-cent values, no Laravel boot.
 */
final class LoanForecastEngineTest extends UnitTestCase
{
    #[Test]
    public function full_year_interest_matches_the_k_worked_example(): void
    {
        $term = new LoanTerm(
            principalCents: 18_000_000, // R180,000
            rateBps: 400,               // 4%
            startDate: new DateTimeImmutable('2026-03-01'),
            endDate: new DateTimeImmutable('2027-02-28'),
        );

        $forecast = (new LoanForecastEngine())->forecast($term);

        $this->assertSame(720_000, $forecast->totalInterestCents);    // R7,200
        $this->assertSame(18_000_000, $forecast->finalBalanceCents);  // unchanged
        $this->assertSame(0, $forecast->totalCapitalisedCents);
    }

    #[Test]
    public function a_non_capitalising_loan_does_not_compound(): void
    {
        $term = new LoanTerm(
            principalCents: 10_000_000,
            rateBps: 1200, // 12%
            startDate: new DateTimeImmutable('2025-03-01'),
            endDate: new DateTimeImmutable('2027-02-28'),
            capitalisesInterest: false,
        );

        $forecast = (new LoanForecastEngine())->forecast($term);

        // Balance never moves — accrued interest is tracked separately (K §11.2).
        $this->assertSame(10_000_000, $forecast->finalBalanceCents);
        $this->assertSame(2_400_000, $forecast->totalInterestCents);   // R12,000 × 2 years
        $this->assertSame(0, $forecast->totalCapitalisedCents);
    }

    #[Test]
    public function a_capitalising_loan_compounds_across_the_boundary(): void
    {
        $term = new LoanTerm(
            principalCents: 10_000_000,
            rateBps: 1200, // 12%
            startDate: new DateTimeImmutable('2025-03-01'),
            endDate: new DateTimeImmutable('2027-02-28'),
            capitalisesInterest: true,
            capitalisationIntervalMonths: 12,
        );

        $forecast = (new LoanForecastEngine())->forecast($term);

        $this->assertSame(11_200_000, $forecast->finalBalanceCents);     // R112,000
        $this->assertSame(2_544_000, $forecast->totalInterestCents);     // R12,000 + R13,440
        $this->assertSame(1_200_000, $forecast->totalCapitalisedCents);  // R12,000
    }

    #[Test]
    public function an_advance_is_not_netted_against_a_repayment(): void
    {
        $term = new LoanTerm(
            principalCents: 10_000_000,
            rateBps: 0,
            startDate: new DateTimeImmutable('2026-03-01'),
            endDate: new DateTimeImmutable('2027-02-28'),
            movements: [
                new LoanMovement(new DateTimeImmutable('2026-06-01'), LoanMovementType::Repayment, 1_000_000),
                new LoanMovement(new DateTimeImmutable('2026-09-01'), LoanMovementType::Advance, 500_000),
            ],
        );

        $forecast = (new LoanForecastEngine())->forecast($term);

        // 10,000,000 − 1,000,000 + 500,000 — the advance increases, never nets.
        $this->assertSame(9_500_000, $forecast->finalBalanceCents);
    }

    #[Test]
    #[DataProvider('repaymentMatrix')]
    public function balance_moves_only_when_a_movement_lands_in_the_window(
        int $expectedFinalCents,
        array $movements,
    ): void {
        $term = new LoanTerm(
            principalCents: 10_000_000,
            rateBps: 0,
            startDate: new DateTimeImmutable('2026-03-01'),
            endDate: new DateTimeImmutable('2027-02-28'),
            movements: $movements,
        );

        $forecast = (new LoanForecastEngine())->forecast($term);

        $this->assertSame($expectedFinalCents, $forecast->finalBalanceCents);
    }

    /**
     * @return array<string, array{int, list<LoanMovement>}>
     */
    public static function repaymentMatrix(): array
    {
        return [
            'no movement' => [10_000_000, []],
            'partial repayment' => [
                9_000_000,
                [new LoanMovement(new DateTimeImmutable('2026-04-01'), LoanMovementType::Repayment, 1_000_000)],
            ],
            'full repayment' => [
                0,
                [new LoanMovement(new DateTimeImmutable('2026-04-01'), LoanMovementType::Repayment, 10_000_000)],
            ],
            'multiple repayments' => [
                7_000_000,
                [
                    new LoanMovement(new DateTimeImmutable('2026-04-01'), LoanMovementType::Repayment, 1_000_000),
                    new LoanMovement(new DateTimeImmutable('2026-05-01'), LoanMovementType::Repayment, 2_000_000),
                ],
            ],
            're-advance after repayment' => [
                10_500_000,
                [
                    new LoanMovement(new DateTimeImmutable('2026-04-01'), LoanMovementType::Repayment, 500_000),
                    new LoanMovement(new DateTimeImmutable('2026-05-01'), LoanMovementType::Advance, 1_000_000),
                ],
            ],
            'movement before start is part of principal' => [
                10_000_000,
                [new LoanMovement(new DateTimeImmutable('2026-02-01'), LoanMovementType::Advance, 1_000_000)],
            ],
            'movement after end is ignored' => [
                10_000_000,
                [new LoanMovement(new DateTimeImmutable('2027-03-01'), LoanMovementType::Advance, 1_000_000)],
            ],
        ];
    }

    #[Test]
    public function forecasts_segments_of_constant_balance_for_the_seven_c_engine(): void
    {
        $term = new LoanTerm(
            principalCents: 10_000_000,
            rateBps: 0,
            startDate: new DateTimeImmutable('2026-03-01'),
            endDate: new DateTimeImmutable('2027-02-28'),
            movements: [
                new LoanMovement(new DateTimeImmutable('2026-06-01'), LoanMovementType::Advance, 1_000_000),
            ],
        );

        $forecast = (new LoanForecastEngine())->forecast($term);

        $this->assertCount(2, $forecast->segments);
        $this->assertSame(10_000_000, $forecast->segments[0]->balanceCents);
        $this->assertSame(11_000_000, $forecast->segments[1]->balanceCents);
    }
}
