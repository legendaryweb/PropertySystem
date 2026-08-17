<?php

namespace Tests\Unit\Support;

use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\MoneyAssertions;
use Tests\Support\UnitTestCase;

final class MoneyAssertionsTest extends UnitTestCase
{
    use MoneyAssertions;

    #[Test]
    public function it_normalises_floats_and_strings_to_integer_cents(): void
    {
        $this->assertSame(5_250_000, $this->toCents(52_500.0));
        $this->assertSame(5_250_000, $this->toCents('52500.00'));
        $this->assertSame(-90_000, $this->toCents(-900.0));
    }

    #[Test]
    public function it_rounds_half_up_like_money(): void
    {
        $this->assertSame(100, $this->toCents(0.995));
        $this->assertSame(1_395_000, $this->toCents(13_950.0));
    }

    #[Test]
    public function assert_money_equals_passes_on_exact_match(): void
    {
        $this->assertMoneyEquals(
            '6750.00',
            6_750.0,
            'Section 7C deemed donation',
            'loan=180000 actual=4% official=7.75%',
            'SECTION_7C_OFFICIAL_RATE v2026-07',
        );
    }

    #[Test]
    public function assert_money_within_tolerates_cent_drift(): void
    {
        $this->assertMoneyWithin(2, '9983.80', 9_983.81, 'bond payment');
    }

    #[Test]
    public function assert_money_equals_reports_expected_actual_and_context(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessageMatches('/EXPECTED: R6,750\.00/');
        $this->expectExceptionMessageMatches('/ACTUAL:   R7,200\.00/');
        $this->expectExceptionMessageMatches('/loan=180000 actual=4% official=7\.75%/');
        $this->expectExceptionMessageMatches('/SECTION_7C_OFFICIAL_RATE v2026-07/');

        $this->assertMoneyEquals(
            '6750.00',
            7_200.0,
            'Section 7C deemed donation',
            'loan=180000 actual=4% official=7.75%',
            'SECTION_7C_OFFICIAL_RATE v2026-07',
        );
    }
}
