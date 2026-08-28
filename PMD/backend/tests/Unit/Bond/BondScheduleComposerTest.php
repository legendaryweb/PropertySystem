<?php

namespace Tests\Unit\Bond;

use App\Domain\Bond\BondMovement;
use App\Domain\Bond\BondMovementType;
use App\Domain\Bond\BondRateChange;
use App\Domain\Bond\BondScheduleComposer;
use App\Domain\Finance\ValueLabel;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\PmdVectors;
use Tests\Support\MoneyAssertions;
use Tests\Support\UnitTestCase;

final class BondScheduleComposerTest extends UnitTestCase
{
    use MoneyAssertions;

    private BondScheduleComposer $composer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->composer = new BondScheduleComposer;
    }

    #[Test]
    public function a_bond_without_movements_still_projects_the_january_instalment(): void
    {
        $v = PmdVectors::JANUARY_2026_12PCT;
        $periods = $this->composer->schedule(
            $v['principal_cents'],
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-31'),
            $v['scheduled_repayment_cents'],
            [new BondRateChange(new DateTimeImmutable('2025-01-01'), $v['rate_bps'])],
            [],
        );

        $this->assertCount(1, $periods);
        $input = 'no captured movements; projected last-day instalment R13,213.01 at 12%';
        $this->assertCents($v['interest_cents'], $periods[0]->interestCents, 'projected January interest', $input, 'BondScheduleComposer v1');
        $this->assertCents($v['capital_cents'], $periods[0]->capitalCents, 'projected January capital', $input, 'BondScheduleComposer v1');
        $this->assertCents($v['closing_cents'], $periods[0]->closingCents, 'projected January closing', $input, 'BondScheduleComposer v1');
        $this->assertSame(ValueLabel::Projected, $periods[0]->label);
    }

    #[Test]
    public function a_captured_scheduled_repayment_is_actual_and_not_duplicated(): void
    {
        $v = PmdVectors::JANUARY_2026_12PCT;
        $periods = $this->composer->schedule(
            $v['principal_cents'],
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-31'),
            $v['scheduled_repayment_cents'],
            [new BondRateChange(new DateTimeImmutable('2025-01-01'), $v['rate_bps'])],
            [new BondMovement(new DateTimeImmutable('2026-01-31'), BondMovementType::ScheduledRepayment, $v['scheduled_repayment_cents'])],
        );

        $this->assertCents($v['closing_cents'], $periods[0]->closingCents, 'January closing with captured instalment', 'one actual scheduled repayment', 'BondScheduleComposer v1');
        $this->assertSame(ValueLabel::Actual, $periods[0]->label);
        $this->assertSame($v['scheduled_repayment_cents'], $periods[0]->scheduledRepaymentCents);
    }

    #[Test]
    public function months_after_the_last_statement_are_projected(): void
    {
        $v = PmdVectors::JANUARY_2026_12PCT;
        $periods = $this->composer->schedule(
            $v['principal_cents'],
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-02-28'),
            $v['scheduled_repayment_cents'],
            [new BondRateChange(new DateTimeImmutable('2025-01-01'), $v['rate_bps'])],
            [new BondMovement(new DateTimeImmutable('2026-01-31'), BondMovementType::ScheduledRepayment, $v['scheduled_repayment_cents'])],
            new DateTimeImmutable('2026-01-31'),
        );

        $this->assertCount(2, $periods);
        $this->assertSame(ValueLabel::Actual, $periods[0]->label);
        $this->assertSame(ValueLabel::Projected, $periods[1]->label);
        $this->assertCents(
            PmdVectors::TWELVE_MONTH_2026[1]['interest_cents'],
            $periods[1]->interestCents,
            'February projected interest',
            'January statement on 31 Jan; February uses the projected instalment',
            'BondScheduleComposer v1',
        );
        $this->assertCents(
            PmdVectors::TWELVE_MONTH_2026[1]['closing_cents'],
            $periods[1]->closingCents,
            'February projected closing',
            'January statement on 31 Jan; February uses the projected instalment',
            'BondScheduleComposer v1',
        );
    }

    #[Test]
    public function an_additional_repayment_shortens_remaining_months_to_the_pinned_count(): void
    {
        $v = PmdVectors::JANUARY_2026_12PCT;
        $extra = PmdVectors::JANUARY_2026_ADDITIONAL;
        $rates = [new BondRateChange(new DateTimeImmutable('2025-01-01'), $v['rate_bps'])];
        $asAt = new DateTimeImmutable('2026-02-01');
        $without = $this->composer->remainingMonths(
            $v['principal_cents'],
            new DateTimeImmutable('2026-01-01'),
            $asAt,
            $v['scheduled_repayment_cents'],
            $rates,
            [new BondMovement(new DateTimeImmutable('2026-01-31'), BondMovementType::ScheduledRepayment, $v['scheduled_repayment_cents'])],
        );
        $with = $this->composer->remainingMonths(
            $v['principal_cents'],
            new DateTimeImmutable('2026-01-01'),
            $asAt,
            $v['scheduled_repayment_cents'],
            $rates,
            [
                new BondMovement(new DateTimeImmutable('2026-01-10'), BondMovementType::AdditionalRepayment, $extra['additional_cents']),
                new BondMovement(new DateTimeImmutable('2026-01-31'), BondMovementType::ScheduledRepayment, $v['scheduled_repayment_cents']),
            ],
        );

        $this->assertSame(
            PmdVectors::REMAINING_MONTHS_AFTER_JANUARY_2026,
            $without,
            'Remaining months after January without extra capital must match the pinned settlement count.',
        );
        $this->assertSame(
            PmdVectors::REMAINING_MONTHS_AFTER_JANUARY_2026_WITH_EXTRA,
            $with,
            'Remaining months after the R50,000 extra must match the pinned shortened count.',
        );
        $this->assertLessThan($without, $with);
    }
}
