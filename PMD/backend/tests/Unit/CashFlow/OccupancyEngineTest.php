<?php

namespace Tests\Unit\CashFlow;

use App\Domain\CashFlow\OccupancyEngine;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\PmdVectors;
use Tests\Support\MoneyAssertions;
use Tests\Support\UnitTestCase;

final class OccupancyEngineTest extends UnitTestCase
{
    use MoneyAssertions;

    #[Test]
    public function eleven_january_vacancy_days_are_prorated_not_inferred_from_receipts(): void
    {
        $v = PmdVectors::JANUARY_VACANCY_11_DAYS;
        $engine = new OccupancyEngine;
        $days = $engine->vacancyDays(
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-31'),
            [[new DateTimeImmutable('2026-01-10'), new DateTimeImmutable('2026-01-20')]],
        );
        $split = $engine->split($v['contractual_cents'], 0, $days, $v['days_in_month']);

        $this->assertSame(11, $days);
        $input = 'contractual R9,500; vacant 10–20 Jan 2026 inclusive (11 of 31 days); nothing received';
        $this->assertCents($v['vacancy_cents'], $split->vacancyCents, 'vacancy', $input, 'OccupancyEngine v1');
        $this->assertCents($v['occupied_cents'], $split->occupiedContractualCents, 'occupied contractual', $input, 'OccupancyEngine v1');
        $this->assertCents($v['occupied_cents'], $split->arrearsCents, 'arrears', $input, 'OccupancyEngine v1');
        $this->assertSame(0, $split->unrecoverableArrearsCents);
    }

    #[Test]
    public function unpaid_occupied_rent_is_arrears_until_an_explicit_write_off(): void
    {
        $engine = new OccupancyEngine;
        $partial = PmdVectors::JANUARY_PARTIAL_RECEIPT;
        $open = $engine->split($partial['contractual_cents'], $partial['received_cents'], 0, 31);

        $this->assertCents($partial['arrears_cents'], $open->arrearsCents, 'open arrears', 'R9,500 contractual, R5,000 received, no vacancy', 'OccupancyEngine v1');
        $this->assertSame(0, $open->unrecoverableArrearsCents);

        $written = PmdVectors::JANUARY_WRITE_OFF;
        $closed = $engine->split(
            $written['contractual_cents'],
            $written['received_cents'],
            0,
            31,
            $written['written_off_cents'],
        );

        $this->assertCents($written['arrears_cents'], $closed->arrearsCents, 'arrears after write-off', 'R4,500 explicit write-off of unpaid occupied rent', 'OccupancyEngine v1');
        $this->assertCents($written['unrecoverable_cents'], $closed->unrecoverableArrearsCents, 'unrecoverable', 'R4,500 explicit write-off of unpaid occupied rent', 'OccupancyEngine v1');
    }

    #[Test]
    public function overlapping_vacancy_ranges_are_a_day_union(): void
    {
        $engine = new OccupancyEngine;
        $days = $engine->vacancyDays(
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-31'),
            [
                [new DateTimeImmutable('2026-01-10'), new DateTimeImmutable('2026-01-20')],
                [new DateTimeImmutable('2026-01-15'), new DateTimeImmutable('2026-01-18')],
            ],
        );

        $this->assertSame(11, $days);
    }
}
