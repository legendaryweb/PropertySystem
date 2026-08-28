<?php

namespace Tests\Unit\Finance;

use App\Domain\Finance\Money;
use App\Domain\Finance\Rounding;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class MoneyTest extends UnitTestCase
{
    #[Test]
    public function decimal_strings_round_trip_including_negatives(): void
    {
        $this->assertSame('-900.00', Money::fromDecimalString('-900.00')->toDecimalString());
        $this->assertSame('9500.00', Money::fromDecimalString('9500')->toDecimalString());
        $this->assertSame(50_000, Money::fromDecimalString('500.00')->cents);
    }

    #[Test]
    public function half_up_rounding_matches_the_january_interest_vector(): void
    {
        $this->assertSame(1_223_014, Rounding::halfUp(120_000_000 * 1_200 * 31, 365 * 10_000));
    }
}
