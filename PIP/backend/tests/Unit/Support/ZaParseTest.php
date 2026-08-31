<?php

namespace Tests\Unit\Support;

use App\Support\ZaParse;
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
            'comma thousands + dot decimal' => ['9,500.00', 950_000],
            'dot decimal' => ['9500.00', 950_000],
            'whole rands' => ['9500', 950_000],
            'rand prefix' => ['R9 500,00', 950_000],
            'rand prefix spaced' => ['R 9 500,00', 950_000],
            'one fraction digit comma' => ['1,50', 150],
            'one fraction digit dot' => ['1.5', 150],
            'three digits after comma are thousands' => ['1,234', 123_400],
            'eu grouped millions' => ['1.234.567,89', 123_456_789],
            'us grouped millions' => ['1,234,567.89', 123_456_789],
            'listing-scale rands' => ['1 250 000', 125_000_000],
            'empty' => ['', null],
            'junk' => ['abc', null],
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
            'whole percent' => ['11', 1_100],
            'dot percent' => ['11.50', 1_150],
            'comma percent' => ['11,50', 1_150],
            'one fraction digit' => ['11.5', 1_150],
            'section 7c contractual' => ['4', 400],
            'percent sign' => ['11%', 1_100],
            'old 1150-means-11.50 habit is refused' => ['1150', null],
            'empty' => ['', null],
        ];
    }

    #[Test]
    #[DataProvider('termCases')]
    public function bond_term_treats_human_years_as_months(string $raw, ?int $expected): void
    {
        $this->assertSame($expected, ZaParse::bondTermToMonths($raw));
    }

    /**
     * @return array<string, array{0: string, 1: ?int}>
     */
    public static function termCases(): array
    {
        return [
            'twenty years' => ['20', 240],
            'comma years' => ['20,0', 240],
            'thirty years' => ['30', 360],
            'already months' => ['240', 240],
            'one year' => ['1', 12],
            'empty' => ['', null],
        ];
    }
}
