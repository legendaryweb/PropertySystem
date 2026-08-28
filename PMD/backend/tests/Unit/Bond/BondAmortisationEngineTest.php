<?php

namespace Tests\Unit\Bond;

use App\Domain\Bond\BondAmortisationEngine;
use App\Domain\Bond\BondMovement;
use App\Domain\Bond\BondMovementType;
use App\Domain\Bond\BondRateChange;
use App\Domain\Finance\ValueLabel;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\PmdVectors;
use Tests\Support\MoneyAssertions;
use Tests\Support\UnitTestCase;

final class BondAmortisationEngineTest extends UnitTestCase
{
    use MoneyAssertions;

    private BondAmortisationEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = new BondAmortisationEngine;
    }

    #[Test]
    public function january_2026_at_12_percent_matches_the_pinned_daily_accrual(): void
    {
        $v = PmdVectors::JANUARY_2026_12PCT;
        $periods = $this->engine->schedule(
            $v['principal_cents'],
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-31'),
            [new BondRateChange(new DateTimeImmutable('2025-01-01'), $v['rate_bps'])],
            [new BondMovement(new DateTimeImmutable('2026-01-31'), BondMovementType::ScheduledRepayment, $v['scheduled_repayment_cents'])],
            ValueLabel::Actual,
        );

        $this->assertCount(1, $periods);
        $period = $periods[0];
        $input = 'principal R1,200,000; 12.00% actual/365; 31 days; instalment R13,213.01';
        $this->assertCents($v['interest_cents'], $period->interestCents, 'January interest', $input, 'BondAmortisationEngine v1');
        $this->assertCents($v['capital_cents'], $period->capitalCents, 'January scheduled capital', $input, 'BondAmortisationEngine v1');
        $this->assertCents($v['closing_cents'], $period->closingCents, 'January closing principal', $input, 'BondAmortisationEngine v1');
        $this->assertSame(0, $period->additionalCapitalCents);
        $this->assertSame(0, $period->advancesCents);
        $this->assertSame(ValueLabel::Actual, $period->label);
    }

    #[Test]
    public function a_mid_month_rate_change_is_the_sum_of_segments(): void
    {
        $base = PmdVectors::JANUARY_2026_12PCT;
        $split = PmdVectors::JANUARY_2026_RATE_SPLIT;
        $periods = $this->engine->schedule(
            $base['principal_cents'],
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-31'),
            [
                new BondRateChange(new DateTimeImmutable('2025-01-01'), 1_200),
                new BondRateChange(new DateTimeImmutable('2026-01-15'), 1_250),
            ],
            [new BondMovement(new DateTimeImmutable('2026-01-31'), BondMovementType::ScheduledRepayment, $base['scheduled_repayment_cents'])],
            ValueLabel::Actual,
        );

        $this->assertCents(
            $split['interest_cents'],
            $periods[0]->interestCents,
            'rate-split January interest',
            '12.00% to 14 Jan, 12.50% from 15 Jan, 31-day month',
            'BondAmortisationEngine v1',
        );
        $this->assertNotSame(
            $base['interest_cents'],
            $periods[0]->interestCents,
            'A split month must not equal the single-rate annualised month.',
        );
    }

    #[Test]
    public function an_additional_repayment_reduces_principal_and_is_reported_separately(): void
    {
        $base = PmdVectors::JANUARY_2026_12PCT;
        $extra = PmdVectors::JANUARY_2026_ADDITIONAL;
        $periods = $this->engine->schedule(
            $base['principal_cents'],
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-31'),
            [new BondRateChange(new DateTimeImmutable('2025-01-01'), $base['rate_bps'])],
            [
                new BondMovement(new DateTimeImmutable('2026-01-10'), BondMovementType::AdditionalRepayment, $extra['additional_cents']),
                new BondMovement(new DateTimeImmutable('2026-01-31'), BondMovementType::ScheduledRepayment, $base['scheduled_repayment_cents']),
            ],
            ValueLabel::Actual,
        );

        $input = 'R50,000 extra on 10 Jan plus scheduled instalment on 31 Jan';
        $this->assertCents($extra['interest_cents'], $periods[0]->interestCents, 'interest after extra payment', $input, 'BondAmortisationEngine v1');
        $this->assertCents($extra['additional_cents'], $periods[0]->additionalCapitalCents, 'additional capital component', $input, 'BondAmortisationEngine v1');
        $this->assertCents($extra['capital_cents'], $periods[0]->capitalCents, 'scheduled capital still separate', $input, 'BondAmortisationEngine v1');
        $this->assertCents($extra['closing_cents'], $periods[0]->closingCents, 'closing after extra payment', $input, 'BondAmortisationEngine v1');
        $this->assertNotSame($periods[0]->capitalCents, $periods[0]->additionalCapitalCents);
    }

    #[Test]
    public function an_advance_increases_principal_and_is_never_netted(): void
    {
        $base = PmdVectors::JANUARY_2026_12PCT;
        $adv = PmdVectors::JANUARY_2026_ADVANCE;
        $periods = $this->engine->schedule(
            $base['principal_cents'],
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-31'),
            [new BondRateChange(new DateTimeImmutable('2025-01-01'), $base['rate_bps'])],
            [
                new BondMovement(new DateTimeImmutable('2026-01-10'), BondMovementType::Advance, $adv['advance_cents']),
                new BondMovement(new DateTimeImmutable('2026-01-31'), BondMovementType::ScheduledRepayment, $base['scheduled_repayment_cents']),
            ],
            ValueLabel::Actual,
        );

        $input = 'R100,000 advance on 10 Jan plus scheduled instalment on 31 Jan';
        $this->assertCents($adv['interest_cents'], $periods[0]->interestCents, 'interest after advance', $input, 'BondAmortisationEngine v1');
        $this->assertCents($adv['advance_cents'], $periods[0]->advancesCents, 'advance component', $input, 'BondAmortisationEngine v1');
        $this->assertCents($adv['closing_cents'], $periods[0]->closingCents, 'closing after advance', $input, 'BondAmortisationEngine v1');
        $this->assertGreaterThan($base['principal_cents'], $periods[0]->closingCents);
    }

    #[Test]
    public function january_2026_at_12_50_percent_matches_the_pinned_daily_accrual(): void
    {
        $base = PmdVectors::JANUARY_2026_12PCT;
        $v = PmdVectors::JANUARY_2026_1250BPS;
        $periods = $this->engine->schedule(
            $base['principal_cents'],
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-31'),
            [new BondRateChange(new DateTimeImmutable('2025-01-01'), $v['rate_bps'])],
            [new BondMovement(new DateTimeImmutable('2026-01-31'), BondMovementType::ScheduledRepayment, $base['scheduled_repayment_cents'])],
            ValueLabel::Actual,
        );

        $input = 'principal R1,200,000; 12.50% actual/365; 31 days; instalment R13,213.01';
        $this->assertCents($v['interest_cents'], $periods[0]->interestCents, 'January 12.50% interest', $input, 'BondAmortisationEngine v1');
        $this->assertCents($v['capital_cents'], $periods[0]->capitalCents, 'January 12.50% scheduled capital', $input, 'BondAmortisationEngine v1');
        $this->assertCents($v['closing_cents'], $periods[0]->closingCents, 'January 12.50% closing principal', $input, 'BondAmortisationEngine v1');
    }

    #[Test]
    public function a_fee_does_not_split_the_month_or_change_interest(): void
    {
        $v = PmdVectors::JANUARY_2026_12PCT;
        $withFee = $this->engine->schedule(
            $v['principal_cents'],
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-31'),
            [new BondRateChange(new DateTimeImmutable('2025-01-01'), $v['rate_bps'])],
            [
                new BondMovement(new DateTimeImmutable('2026-01-10'), BondMovementType::Fee, 15_000),
                new BondMovement(new DateTimeImmutable('2026-01-31'), BondMovementType::ScheduledRepayment, $v['scheduled_repayment_cents']),
            ],
            ValueLabel::Actual,
        );

        $this->assertCents(
            $v['interest_cents'],
            $withFee[0]->interestCents,
            'January interest with a fee on the 10th',
            'R150 fee on 10 Jan must not change daily accrual',
            'BondAmortisationEngine v1',
        );
        $this->assertCents($v['closing_cents'], $withFee[0]->closingCents, 'closing unchanged by fee', 'fee is not principal', 'BondAmortisationEngine v1');
    }

    #[Test]
    public function a_capitalised_cost_increases_principal_like_an_advance(): void
    {
        $base = PmdVectors::JANUARY_2026_12PCT;
        $adv = PmdVectors::JANUARY_2026_ADVANCE;
        $periods = $this->engine->schedule(
            $base['principal_cents'],
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-31'),
            [new BondRateChange(new DateTimeImmutable('2025-01-01'), $base['rate_bps'])],
            [
                new BondMovement(new DateTimeImmutable('2026-01-10'), BondMovementType::CapitalisedCost, $adv['advance_cents']),
                new BondMovement(new DateTimeImmutable('2026-01-31'), BondMovementType::ScheduledRepayment, $base['scheduled_repayment_cents']),
            ],
            ValueLabel::Actual,
        );

        $input = 'R100,000 capitalised cost on 10 Jan plus scheduled instalment on 31 Jan';
        $this->assertCents($adv['interest_cents'], $periods[0]->interestCents, 'interest after capitalised cost', $input, 'BondAmortisationEngine v1');
        $this->assertCents($adv['closing_cents'], $periods[0]->closingCents, 'closing after capitalised cost', $input, 'BondAmortisationEngine v1');
    }
}
