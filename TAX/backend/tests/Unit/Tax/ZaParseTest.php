<?php

namespace Tests\Unit\Tax;

use App\Domain\Tax\ZaParse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class ZaParseTest extends UnitTestCase
{
    #[Test]
    #[DataProvider('moneyCases')]
    public function money_parses_en_za_without_the_100x_comma_bug(string $raw, ?int $expected): void
    {
        $this->assertSame($expected, ZaParse::moneyToCents($raw));
    }

    /**
     * @return array<string, array{0: string, 1: ?int}>
     */
    public static function moneyCases(): array
    {
        return [
            'comma decimal 2 digits' => ['9500,00', 950_000],
            'nbsp thousands + comma decimal' => ["9\u{00A0}500,00", 950_000],
            'space thousands + comma decimal' => ['9 500,00', 950_000],
            'dot thousands + comma decimal' => ['9.500,00', 950_000],
            'slip comma decimal' => ['R 45,99', 4_599],
            'empty' => ['', null],
        ];
    }

    #[Test]
    #[DataProvider('rateCases')]
    public function percent_parses_to_basis_points_not_raw_bps(string $raw, ?int $expected): void
    {
        $this->assertSame($expected, ZaParse::percentToBps($raw));
    }

    /**
     * @return array<string, array{0: string, 1: ?int}>
     */
    public static function rateCases(): array
    {
        return [
            'whole percent' => ['4', 400],
            'comma percent' => ['7,75', 775],
            'dot percent' => ['9.00', 900],
            'old 1150-means-11.50 habit is refused' => ['1150', null],
        ];
    }
}
