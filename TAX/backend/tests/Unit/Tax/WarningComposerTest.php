<?php

namespace Tests\Unit\Tax;

use App\Domain\Tax\ValueLabel;
use App\Domain\Tax\WarningComposer;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

/**
 * K §13.6 / §17 — the hedged warning shapes. Every warning uses "projected",
 * "approximately", "currently configured" or "may"; a warning is never a bare
 * assertion of a tax outcome (K §18).
 */
final class WarningComposerTest extends UnitTestCase
{
    private WarningComposer $composer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->composer = new WarningComposer();
    }

    #[Test]
    public function section_7c_exposure_is_hedged_and_shows_the_percentage(): void
    {
        $warning = $this->composer->section7cExposure(13_800_000, 15_000_000, '2026/27');

        $this->assertSame(ValueLabel::Warning, $warning->label);
        $this->assertStringContainsString('WARNING:', $warning->message);
        $this->assertStringContainsString('R138,000.00', $warning->message);
        $this->assertStringContainsString('2026/27', $warning->message);
        $this->assertStringContainsString('approximately 92%', $warning->message);
        $this->assertStringContainsString('currently configured', $warning->message);
    }

    #[Test]
    public function increase_exceeds_exemption_is_projected_not_certain(): void
    {
        $warning = $this->composer->increaseExceedsExemption(25_000_000);

        $this->assertSame(ValueLabel::Warning, $warning->label);
        $this->assertStringContainsString('R250,000.00', $warning->message);
        $this->assertStringContainsString('is projected to push', $warning->message);
        $this->assertStringContainsString('current annual exemption', $warning->message);
    }

    #[Test]
    public function rate_trade_off_names_the_lender_and_hedges_with_may(): void
    {
        $warning = $this->composer->rateTradeOff('Darren');

        $this->assertStringContainsString('Darren', $warning->message);
        $this->assertStringContainsString('may reduce section 7C exposure', $warning->message);
        $this->assertStringContainsString('increase', $warning->message);
    }

    #[Test]
    public function higher_bracket_warning_is_hedged(): void
    {
        $warning = $this->composer->higherMarginalBracket();

        $this->assertStringContainsString('may move taxable income', $warning->message);
        $this->assertStringContainsString('higher marginal tax bracket', $warning->message);
    }

    #[Test]
    public function new_official_rate_asks_for_recalculation(): void
    {
        $warning = $this->composer->newOfficialRate();

        $this->assertStringContainsString('new official interest rate', $warning->message);
        $this->assertStringContainsString('Recalculate', $warning->message);
    }

    #[Test]
    public function requires_review_carries_the_requires_review_label(): void
    {
        $warning = $this->composer->requiresReview('Connected-person status could not be established.');

        $this->assertSame(ValueLabel::RequiresReview, $warning->label);
        $this->assertSame('Connected-person status could not be established.', $warning->message);
    }

    #[Test]
    public function a_zero_threshold_renders_zero_percent_without_division_by_zero(): void
    {
        $warning = $this->composer->section7cExposure(1_000_000, 0, '2026/27');

        $this->assertStringContainsString('approximately 0%', $warning->message);
    }
}
