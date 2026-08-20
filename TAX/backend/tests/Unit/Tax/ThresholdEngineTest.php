<?php

namespace Tests\Unit\Tax;

use App\Domain\Tax\ThresholdEngine;
use App\Domain\Tax\ThresholdStatus;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\TaxVectors;
use Tests\Support\UnitTestCase;

/**
 * K §8 — the configurable threshold warning ladder, pinned to the K §8 bands.
 */
final class ThresholdEngineTest extends UnitTestCase
{
    #[Test]
    public function the_k_example_r135000_is_orange(): void
    {
        $result = (new ThresholdEngine())->assess(13_500_000, 15_000_000);

        $this->assertSame(ThresholdStatus::Orange, $result->status);
        $this->assertSame(90.0, $result->percentage);
        $this->assertSame('90%', $result->percentageLabel());

        $wording = $result->wording('section 7C deemed donation', 'annual natural-person donations exemption');

        $this->assertStringContainsString('R135,000.00', $wording);
        $this->assertStringContainsString('90%', $wording);
        $this->assertStringContainsString('current', $wording);
        $this->assertStringContainsString('projected to be utilised', $wording);
    }

    /**
     * @return array<string, array{int, ThresholdStatus}>
     */
    public static function bandBoundaries(): array
    {
        [$green, $amber, $orange, $red] = TaxVectors::DONATIONS_BANDS['defaults'];

        return [
            'below green cap' => [$green - 1, ThresholdStatus::Green],
            'exactly at green cap (70%)' => [$green, ThresholdStatus::Green],
            'exactly at amber cap (85%)' => [$amber, ThresholdStatus::Amber],
            'exactly at orange cap (95%)' => [$orange, ThresholdStatus::Orange],
            'exactly at red cap (100%)' => [$red, ThresholdStatus::Red],
            'one cent over threshold' => [$red + 1, ThresholdStatus::Critical],
        ];
    }

    #[Test]
    #[DataProvider('bandBoundaries')]
    public function band_cutoffs_classify_exactly(int $amountCents, ThresholdStatus $expected): void
    {
        $result = (new ThresholdEngine())->assess($amountCents, 15_000_000);

        $this->assertSame($expected, $result->status);
    }

    #[Test]
    public function a_custom_band_ladder_is_honoured(): void
    {
        $result = (new ThresholdEngine())->assess(80_000, 100_000, [50, 70, 90, 100]);

        $this->assertSame(ThresholdStatus::Orange, $result->status);
    }

    #[Test]
    public function a_non_positive_threshold_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ThresholdEngine())->assess(100, 0);
    }

    #[Test]
    public function a_malformed_band_ladder_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ThresholdEngine())->assess(100, 100, [70, 85, 95]);
    }

    #[Test]
    public function descending_bands_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ThresholdEngine())->assess(100, 100, [70, 95, 85, 100]);
    }
}
