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
            'old 1150-means-11.50 habit is refused' => ['1150', null],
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
            'already months' => ['240', 240],
        ];
    }
}
