<?php

namespace Tests\Unit\Fixtures;

use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\PmdVectors;
use Tests\Support\UnitTestCase;

final class FixtureIntegrityTest extends UnitTestCase
{
    #[Test]
    public function cash_flow_vector_matches_l_6_1(): void
    {
        $v = PmdVectors::CASH_FLOW_L61;

        $this->assertSame(950_000, $v['vacancy_adjusted_rental_cents']);
        $this->assertSame(310_000, $v['operating_expenses_cents']);
        $this->assertSame(640_000, $v['noi_cents']);
        $this->assertSame(590_000, $v['bond_interest_cents']);
        $this->assertSame(50_000, $v['profit_cents']);
        $this->assertSame(140_000, $v['bond_capital_cents']);
        $this->assertSame(730_000, $v['total_bond_payment_cents']);
        $this->assertSame(-90_000, $v['net_cash_flow_cents']);
    }

    #[Test]
    public function january_interest_vector_is_the_independently_rounded_daily_accrual(): void
    {
        $v = PmdVectors::JANUARY_2026_12PCT;

        $this->assertSame(120_000_000, $v['principal_cents']);
        $this->assertSame(1_223_014, $v['interest_cents']);
        $this->assertSame(98_287, $v['capital_cents']);
        $this->assertSame(119_901_713, $v['closing_cents']);
    }

    #[Test]
    public function write_off_vector_subtracts_only_the_explicit_unrecoverable_amount(): void
    {
        $open = PmdVectors::JANUARY_PARTIAL_RECEIPT;
        $written = PmdVectors::JANUARY_WRITE_OFF;

        $this->assertSame(950_000, $open['vacancy_adjusted_cents']);
        $this->assertSame(500_000, $open['received_cents']);
        $this->assertSame(450_000, $open['arrears_cents']);
        $this->assertSame(500_000, $written['vacancy_adjusted_cents']);
        $this->assertSame(450_000, $written['unrecoverable_cents']);
    }

    #[Test]
    public function rate_split_vector_is_the_sum_of_segments(): void
    {
        $v = PmdVectors::JANUARY_2026_RATE_SPLIT;

        $this->assertSame(
            $v['segment_1_interest_cents'] + $v['segment_2_interest_cents'],
            $v['interest_cents'],
        );
        $this->assertSame(1_250_959, $v['interest_cents']);
    }
}
