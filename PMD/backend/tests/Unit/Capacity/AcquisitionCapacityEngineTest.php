<?php

namespace Tests\Unit\Capacity;

use App\Domain\Capacity\AcquisitionCapacityEngine;
use App\Domain\Finance\ValueLabel;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\PmdVectors;
use Tests\Support\UnitTestCase;

final class AcquisitionCapacityEngineTest extends UnitTestCase
{
    #[Test]
    public function months_to_capacity_never_consumes_the_protected_reserve(): void
    {
        $v = PmdVectors::CAPACITY;
        $result = (new AcquisitionCapacityEngine)->project(
            $v['available_cash_cents'],
            $v['reserve_cents'],
            $v['required_cents'],
            $v['monthly_cents'],
            ['assumption-1'],
        );

        $this->assertSame($v['usable_cents'], $result->availableCapitalCents);
        $this->assertSame($v['months'], $result->monthsToCapacity);
        $this->assertSame(ValueLabel::Projected, $result->label);
        $this->assertSame(['assumption-1'], $result->assumptionIds);
        $this->assertStringContainsString('not bank approval', $result->wording);
    }

    #[Test]
    public function zero_gap_is_zero_months(): void
    {
        $result = (new AcquisitionCapacityEngine)->project(5_000_000, 1_000_000, 3_000_000, 100_000, []);

        $this->assertSame(0, $result->monthsToCapacity);
    }
}
