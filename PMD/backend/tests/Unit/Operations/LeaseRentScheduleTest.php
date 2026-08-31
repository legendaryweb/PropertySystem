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

    #[Test]
    public function collected_escalation_bps_compounds_on_the_anniversary(): void
    {
        $schedule = new LeaseRentSchedule;
        $start = new DateTimeImmutable('2025-03-01');

        $this->assertSame(
            950_000,
            $schedule->rentOn(950_000, [], new DateTimeImmutable('2026-02-28'), 1_000, $start, 3),
        );
        $this->assertSame(
            1_045_000,
            $schedule->rentOn(950_000, [], new DateTimeImmutable('2026-03-01'), 1_000, $start, 3),
        );
        $this->assertSame(
            1_149_500,
            $schedule->rentOn(950_000, [], new DateTimeImmutable('2027-03-01'), 1_000, $start, 3),
        );
    }
}
