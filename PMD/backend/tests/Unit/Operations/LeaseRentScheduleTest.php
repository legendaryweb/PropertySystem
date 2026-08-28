<?php

namespace Tests\Unit\Operations;

use App\Domain\Operations\LeaseRentSchedule;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class LeaseRentScheduleTest extends UnitTestCase
{
    #[Test]
    public function a_later_escalation_does_not_rewrite_earlier_months(): void
    {
        $schedule = new LeaseRentSchedule;
        $escalations = [
            [new DateTimeImmutable('2026-03-01'), 1_045_000],
        ];

        $this->assertSame(
            950_000,
            $schedule->rentOn(950_000, $escalations, new DateTimeImmutable('2026-01-15')),
        );
        $this->assertSame(
            1_045_000,
            $schedule->rentOn(950_000, $escalations, new DateTimeImmutable('2026-03-01')),
        );
        $this->assertSame(
            1_045_000,
            $schedule->rentOn(950_000, $escalations, new DateTimeImmutable('2026-12-01')),
        );
    }
}
