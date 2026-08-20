<?php

namespace Tests\Unit\Tax;

use App\Domain\Tax\DonationsAllowanceTracker;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FakeTaxRuleRepository;
use Tests\Support\UnitTestCase;

/**
 * K §19.2 regression guards — updating a later tax year's rules must not alter
 * an earlier year's calculation, and a historical calculation re-runs to the
 * same cent after later versions exist (§16.3).
 */
final class RuleYearRegressionTest extends UnitTestCase
{
    private const AFTER = __DIR__.'/../../Fixtures/SarsRules/rule_change_2026_after.json';
    private const AS_OF = '2026-08-01';

    #[Test]
    public function updating_a_later_year_leaves_an_earlier_year_identical(): void
    {
        $before = new DonationsAllowanceTracker(new FakeTaxRuleRepository());
        $after = new DonationsAllowanceTracker(new FakeTaxRuleRepository(self::AFTER));

        $asOf = new DateTimeImmutable(self::AS_OF);

        $before2024 = $before->assess('2024/25', $asOf, 20_000_000);
        $after2024 = $after->assess('2024/25', $asOf, 20_000_000);

        // 2024/25 is identical to the cent even though the 2026/27 exemption moved.
        $this->assertSame(10_000_000, $before2024->annualExemptionCents);
        $this->assertSame(10_000_000, $after2024->annualExemptionCents);
        $this->assertSame(10_000_000, $after2024->taxableDonationCents);
        $this->assertSame(2_000_000, $after2024->donationsTaxCents);

        // The "after" catalogue really did change the 2026/27 exemption.
        $this->assertSame(15_000_000, $before->assess('2026/27', $asOf, 0)->annualExemptionCents);
        $this->assertSame(16_000_000, $after->assess('2026/27', $asOf, 0)->annualExemptionCents);
    }

    #[Test]
    public function a_historical_calculation_reruns_reproducibly(): void
    {
        $before = new DonationsAllowanceTracker(new FakeTaxRuleRepository());
        $after = new DonationsAllowanceTracker(new FakeTaxRuleRepository(self::AFTER));

        $asOf = new DateTimeImmutable(self::AS_OF);

        $a = $before->assess('2024/25', $asOf, 35_000_000);
        $b = $after->assess('2024/25', $asOf, 35_000_000);

        // R350,000 donation in 2024/25: R250,000 taxable @ 20% = R50,000 tax.
        $this->assertSame(25_000_000, $a->taxableDonationCents);
        $this->assertSame(5_000_000, $a->donationsTaxCents);
        $this->assertSame($a->taxableDonationCents, $b->taxableDonationCents);
        $this->assertSame($a->donationsTaxCents, $b->donationsTaxCents);
    }
}
