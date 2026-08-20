<?php

namespace Tests\Unit\Tax;

use App\Domain\Tax\DonationsAllowanceTracker;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FakeTaxRuleRepository;
use Tests\Support\UnitTestCase;

/**
 * K §7 — the per-natural-person, per-tax-year donations allowance, pinned to
 * the K §7.1 exemption increase and the progressive donations-tax rate.
 */
final class DonationsAllowanceTrackerTest extends UnitTestCase
{
    private const AS_OF = '2026-08-01';

    #[Test]
    public function resolves_the_annual_exemption_per_tax_year(): void
    {
        $tracker = new DonationsAllowanceTracker(new FakeTaxRuleRepository());

        $this->assertSame(
            15_000_000,
            $tracker->assess('2026/27', $this->asOf(), 0)->annualExemptionCents,
        );
        $this->assertSame(
            10_000_000,
            $tracker->assess('2024/25', $this->asOf(), 0)->annualExemptionCents,
        );
    }

    #[Test]
    public function a_donation_within_the_exemption_is_not_taxable(): void
    {
        $result = (new DonationsAllowanceTracker(new FakeTaxRuleRepository()))
            ->assess('2026/27', $this->asOf(), 10_000_000);

        $this->assertSame(15_000_000, $result->annualExemptionCents);
        $this->assertSame(15_000_000, $result->availableExemptionCents);
        $this->assertSame(0, $result->taxableDonationCents);
        $this->assertSame(0, $result->donationsTaxCents);
    }

    #[Test]
    public function a_donation_above_the_exemption_is_taxable_at_20_percent(): void
    {
        $result = (new DonationsAllowanceTracker(new FakeTaxRuleRepository()))
            ->assess('2026/27', $this->asOf(), 20_000_000);

        $this->assertSame(5_000_000, $result->taxableDonationCents);
        $this->assertSame(1_000_000, $result->donationsTaxCents);
    }

    #[Test]
    public function multiple_donations_share_one_annual_exemption(): void
    {
        $tracker = new DonationsAllowanceTracker(new FakeTaxRuleRepository());

        $first = $tracker->assess('2026/27', $this->asOf(), 12_000_000);
        $this->assertSame(0, $first->taxableDonationCents);
        $this->assertSame(15_000_000, $first->availableExemptionCents);

        $second = $tracker->assess('2026/27', $this->asOf(), 12_000_000, 12_000_000);
        $this->assertSame(3_000_000, $second->availableExemptionCents);
        $this->assertSame(9_000_000, $second->taxableDonationCents);
        $this->assertSame(1_800_000, $second->donationsTaxCents);

        // Two R120k donations across the year: R240k − R150k = R90k taxable.
        $this->assertSame(9_000_000, $first->taxableDonationCents + $second->taxableDonationCents);
    }

    #[Test]
    public function donations_tax_is_progressive_above_r30m(): void
    {
        $result = (new DonationsAllowanceTracker(new FakeTaxRuleRepository()))
            ->assess('2026/27', $this->asOf(), 3_020_000_000);

        $this->assertSame(3_005_000_000, $result->taxableDonationCents);
        $this->assertSame(601_250_000, $result->donationsTaxCents);
    }

    #[Test]
    public function a_result_records_the_rule_rows_it_resolved(): void
    {
        $result = (new DonationsAllowanceTracker(new FakeTaxRuleRepository()))
            ->assess('2026/27', $this->asOf(), 0);

        $this->assertNotSame('', $result->exemptionRuleRowId);
        $this->assertNotSame('', $result->rateRuleRowId);
    }

    private function asOf(): DateTimeImmutable
    {
        return new DateTimeImmutable(self::AS_OF);
    }
}
