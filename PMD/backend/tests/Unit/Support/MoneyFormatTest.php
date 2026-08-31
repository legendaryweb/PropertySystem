<?php

namespace Tests\Unit\Support;

use App\Support\MoneyFormat;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class MoneyFormatTest extends UnitTestCase
{
    #[Test]
    public function unvalued_amounts_are_null_not_fake_zero(): void
    {
        $this->assertNull(MoneyFormat::decimal(null));
        $this->assertSame('0.00', MoneyFormat::decimal(0));
        $this->assertSame('9500.00', MoneyFormat::decimal(950_000));
    }
}
