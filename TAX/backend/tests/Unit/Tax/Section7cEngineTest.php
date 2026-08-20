<?php

namespace Tests\Unit\Tax;

use App\Domain\Tax\LoanForecastEngine;
use App\Domain\Tax\LoanForecastSegment;
use App\Domain\Tax\LoanTerm;
use App\Domain\Tax\Section7cEngine;
use App\Domain\Tax\Section7cInput;
use App\Domain\Tax\ValueLabel;
use App\Domain\TaxRules\TaxRuleNotFoundException;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\TaxVectors;
use Tests\Support\FakeTaxRuleRepository;
use Tests\Support\UnitTestCase;

/**
 * K §6 — the section 7C deemed-donation engine, pinned to the K §6.5 vector.
 */
final class Section7cEngineTest extends UnitTestCase
{
    private const CONSTANT_775 = __DIR__.'/../../Fixtures/SarsRules/section7c_constant_775.json';
    private const EMPTY = __DIR__.'/../../Fixtures/SarsRules/empty.json';

    #[Test]
    public function matches_the_k_worked_example_exactly(): void
    {
        $result = $this->engineAtConstantRate()->calculate(new Section7cInput(
            segments: $this->segments(18_000_000, 400, '2026-03-01', '2027-02-28'),
            contractualRateBps: 400,
            connectedPerson: true,
        ));

        $this->assertSame(1_395_000, $result->officialInterestCents);
        $this->assertSame(720_000, $result->actualInterestCents);
        $this->assertSame(675_000, $result->deemedDonationCents);
        $this->assertSame(ValueLabel::Calculated, $result->label);
        $this->assertCount(1, $result->segments);
    }

    #[Test]
    #[DataProvider('boundaries')]
    public function deemed_donation_flips_at_the_official_rate(int $actualRateBps, int $expectedDeemed): void
    {
        $result = $this->engineAtConstantRate()->calculate(new Section7cInput(
            segments: $this->segments(18_000_000, $actualRateBps, '2026-03-01', '2027-02-28'),
            contractualRateBps: $actualRateBps,
            connectedPerson: true,
        ));

        $this->assertSame($expectedDeemed, $result->deemedDonationCents);
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function boundaries(): array
    {
        $matrix = TaxVectors::section7cBoundaries();

        return array_map(
            static fn (array $row): array => [$row[0], $row[2]],
            $matrix,
        );
    }

    #[Test]
    public function a_mid_year_rate_change_splits_into_segments_and_sums_them(): void
    {
        // The production catalogue moves 7.75% → 8.00% on 2026-06-01.
        $engine = new Section7cEngine(new FakeTaxRuleRepository());
        $result = $engine->calculate(new Section7cInput(
            segments: $this->segments(18_000_000, 400, '2026-03-01', '2027-02-28'),
            contractualRateBps: 400,
            connectedPerson: true,
        ));

        $this->assertCount(2, $result->segments);
        $this->assertSame(775, $result->segments[0]->officialRateBps);
        $this->assertSame(800, $result->segments[1]->officialRateBps);

        $sum = array_sum(array_map(
            static fn ($s): int => $s->deemedDonationCents,
            $result->segments,
        ));

        $this->assertSame($sum, $result->deemedDonationCents);
        $this->assertGreaterThan(675_000, $result->deemedDonationCents);
    }

    #[Test]
    public function a_seven_c_run_never_inflates_the_principal(): void
    {
        $result = $this->engineAtConstantRate()->calculate(new Section7cInput(
            segments: $this->segments(18_000_000, 400, '2026-03-01', '2027-02-28'),
            contractualRateBps: 400,
            connectedPerson: true,
        ));

        foreach ($result->segments as $segment) {
            $this->assertSame(18_000_000, $segment->balanceCents);
        }
    }

    #[Test]
    public function unknown_connected_person_status_requires_review_but_still_calculates(): void
    {
        $result = $this->engineAtConstantRate()->calculate(new Section7cInput(
            segments: $this->segments(18_000_000, 400, '2026-03-01', '2027-02-28'),
            contractualRateBps: 400,
            connectedPerson: null,
        ));

        $this->assertSame(ValueLabel::RequiresReview, $result->label);
        $this->assertNotNull($result->reviewReason);
        $this->assertSame(675_000, $result->deemedDonationCents);
    }

    #[Test]
    public function a_non_connected_person_yields_no_deemed_donation(): void
    {
        $result = $this->engineAtConstantRate()->calculate(new Section7cInput(
            segments: $this->segments(18_000_000, 400, '2026-03-01', '2027-02-28'),
            contractualRateBps: 400,
            connectedPerson: false,
        ));

        $this->assertSame(0, $result->deemedDonationCents);
        $this->assertSame(ValueLabel::Calculated, $result->label);
    }

    #[Test]
    public function a_statutory_exclusion_yields_zero_and_keeps_the_reason(): void
    {
        $result = $this->engineAtConstantRate()->calculate(new Section7cInput(
            segments: $this->segments(18_000_000, 400, '2026-03-01', '2027-02-28'),
            contractualRateBps: 400,
            connectedPerson: true,
            excluded: true,
            exclusionReason: 'Below the de minimis loan threshold.',
        ));

        $this->assertSame(0, $result->deemedDonationCents);
        $this->assertSame(ValueLabel::Calculated, $result->label);
        $this->assertSame('Below the de minimis loan threshold.', $result->reviewReason);
    }

    #[Test]
    public function a_missing_official_rate_throws_instead_of_defaulting(): void
    {
        $engine = new Section7cEngine(new FakeTaxRuleRepository(self::EMPTY));

        $this->expectException(TaxRuleNotFoundException::class);

        $engine->calculate(new Section7cInput(
            segments: $this->segments(18_000_000, 400, '2026-03-01', '2027-02-28'),
            contractualRateBps: 400,
            connectedPerson: true,
        ));
    }

    private function engineAtConstantRate(): Section7cEngine
    {
        return new Section7cEngine(new FakeTaxRuleRepository(self::CONSTANT_775));
    }

    /**
     * @return list<LoanForecastSegment>
     */
    private function segments(int $principalCents, int $rateBps, string $from, string $to): array
    {
        $term = new LoanTerm($principalCents, $rateBps, new DateTimeImmutable($from), new DateTimeImmutable($to));

        return (new LoanForecastEngine())->forecast($term)->segments;
    }
}
