<?php

namespace Tests\Unit\Tax;

use App\Domain\Tax\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class MoneyTest extends UnitTestCase
{
    #[Test]
    public function to_cents_and_to_decimal_round_trip_without_floats(): void
    {
        $this->assertSame(18_000_000, Money::toCents('180000.00'));
        $this->assertSame('180000.00', Money::toDecimal(18_000_000));
        $this->assertSame(-150, Money::toCents('-1.50'));
        $this->assertSame('-1.50', Money::toDecimal(-150));
        $this->assertSame(100, Money::toCents('1'));
        $this->assertSame('0.00', Money::toDecimal(0));
    }

    #[Test]
    public function formatted_is_wording_only_with_thousands_separators(): void
    {
        $this->assertSame('135,000.00', Money::formatted(13_500_000));
        $this->assertSame('-1.00', Money::formatted(-100));
    }

    #[Test]
    public function more_than_two_decimal_places_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Money '1.234' has more than 2 decimal places.");
        Money::toCents('1.234');
    }

    #[Test]
    public function non_decimal_text_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Money '12a.00' is not a decimal string.");
        Money::toCents('12a.00');
    }
}
