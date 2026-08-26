<?php

namespace Tests\Unit\Period;

use App\Domain\CashFlow\PropertyCashFlowEngine;
use App\Domain\Finance\PeriodKind;
use App\Domain\Finance\ValueLabel;
use App\Domain\Period\PeriodBuilder;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\PmdVectors;
use Tests\Support\UnitTestCase;

final class PeriodBuilderTest extends UnitTestCase
{
    #[Test]
    public function an_actual_supersedes_a_projection_without_deleting_it(): void
    {
        $v = PmdVectors::CASH_FLOW_L61;
        $engine = new PropertyCashFlowEngine;
        $builder = new PeriodBuilder;
        $month = new DateTimeImmutable('2026-01-01');

        $projectedFlow = $engine->compute(
            $v['contractual_rental_cents'],
            0,
            0,
            0,
            $v['operating_expenses_cents'],
            $v['bond_interest_cents'],
            $v['bond_capital_cents'],
            0,
            $v['total_bond_payment_cents'],
            ValueLabel::Projected,
        );
        $actualFlow = $engine->compute(
            $v['contractual_rental_cents'],
            0,
            0,
            0,
            $v['operating_expenses_cents'],
            $v['bond_interest_cents'],
            $v['bond_capital_cents'],
            0,
            $v['total_bond_payment_cents'],
            ValueLabel::Actual,
        );

        $projected = $builder->month($month, PeriodKind::Projected, $projectedFlow, '1', [], 'proj-1');
        $actual = $builder->month($month, PeriodKind::Current, $actualFlow, '1', [], 'act-1');
        $pair = $builder->supersede($projected, $actual, 'act-1');

        $this->assertSame('proj-1', $pair['projected']->id);
        $this->assertSame('act-1', $pair['projected']->supersededBy);
        $this->assertSame(PeriodKind::Projected, $pair['projected']->kind);
        $this->assertSame($v['profit_cents'], $pair['projected']->figures['profit_after_interest_cents']);
        $this->assertNull($pair['actual']->supersededBy);
        $this->assertSame('act-1', $pair['actual']->id);
    }

    #[Test]
    public function an_annual_roll_up_sums_months_and_never_recomputes_the_formula(): void
    {
        $v = PmdVectors::CASH_FLOW_L61;
        $engine = new PropertyCashFlowEngine;
        $builder = new PeriodBuilder;
        $months = [];
        for ($i = 1; $i <= 12; $i++) {
            $flow = $engine->compute(
                $v['contractual_rental_cents'],
                0,
                0,
                0,
                $v['operating_expenses_cents'],
                $v['bond_interest_cents'],
                $v['bond_capital_cents'],
                0,
                $v['total_bond_payment_cents'],
                ValueLabel::Actual,
            );
            $months[] = $builder->month(
                new DateTimeImmutable(sprintf('2026-%02d-01', $i)),
                PeriodKind::Current,
                $flow,
                '1',
            );
        }
        $year = $builder->year($months);

        $this->assertSame(PeriodKind::Historical, $year->kind);
        $this->assertSame(ValueLabel::Calculated, $year->label);
        $this->assertSame(600_000, $year->figures['profit_after_interest_cents']);
        $this->assertSame(-1_080_000, $year->figures['net_cash_flow_cents']);
    }
}
