<?php

namespace Tests\Unit\TaxRules;

use App\Domain\TaxRules\RuleResolution;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\Support\UnitTestCase;

/**
 * The value object must convert decimal strings to integer cents / basis
 * points without floating-point arithmetic (M §7.2, K §4.3). These are bare
 * PHP — no framework, no DB.
 */
final class RuleResolutionTest extends UnitTestCase
{
    #[Test]
    #[DataProvider('zarCentsCases')]
    public function converts_zar_decimal_strings_to_integer_cents(string $value, int $expected): void
    {
        $this->assertSame($expected, $this->resolution($value, 'ZAR')->zarCents());
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function zarCentsCases(): array
    {
        return [
            'round rand' => ['150000.00', 15_000_000],
            'zero' => ['0.00', 0],
            'no fraction' => ['100000', 10_000_000],
            'one decimal place' => ['150000.5', 15_000_050],
            'negative' => ['-123.45', -12_345],
        ];
    }

    #[Test]
    #[DataProvider('basisPointsCases')]
    public function converts_percent_decimal_strings_to_basis_points(string $value, int $expected): void
    {
        $this->assertSame($expected, $this->resolution($value, 'percent')->basisPoints());
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function basisPointsCases(): array
    {
        return [
            'official rate' => ['9.25', 925],
            'whole percent' => ['27.00', 2_700],
            'no fraction' => ['8', 800],
            'half percent' => ['0.50', 50],
        ];
    }

    #[Test]
    public function decodes_stored_age_band_json_as_an_associative_array(): void
    {
        // Stored form as the `value` column holds it — a JSON string, not a PHP
        // array we just encoded. Associative decode is the contract: engines
        // read `$bands['under_65']`, not `$bands[0]`.
        $stored = '{"under_65":"23800.00","65_and_over":"34500.00"}';

        $this->assertSame(
            ['under_65' => '23800.00', '65_and_over' => '34500.00'],
            $this->resolution($stored, 'bracket_table')->json(),
        );
    }

    #[Test]
    public function returns_empty_array_for_null_or_blank_value(): void
    {
        $this->assertSame([], $this->resolution(null, 'ratio')->json());
        $this->assertSame([], $this->resolution('', 'ratio')->json());
    }

    #[Test]
    public function bracket_table_returns_the_stored_first_bracket(): void
    {
        $stored = '[{"from":0,"to":245100,"rate":18,"base_amount":0}]';

        $table = $this->resolution($stored, 'bracket_table')->bracketTable();

        $this->assertSame(0, $table[0]['from']);
        $this->assertSame(245100, $table[0]['to']);
        $this->assertSame(18, $table[0]['rate']);
        $this->assertSame(0, $table[0]['base_amount']);
    }

    #[Test]
    public function bracket_table_rejects_a_scalar_unit(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("SARS rule 'TEST_RULE' has unit 'ZAR', expected bracket_table.");

        $this->resolution('1.00', 'ZAR')->bracketTable();
    }

    #[Test]
    public function rejects_a_unit_mismatch(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("SARS rule 'TEST_RULE' has unit 'percent', expected ZAR.");

        $this->resolution('9.25', 'percent')->zarCents();
    }

    #[Test]
    public function rejects_non_json_value_for_structured_reads(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("SARS rule 'TEST_RULE' carries a non-JSON value for unit 'bracket_table'.");

        $this->resolution('not-json', 'bracket_table')->json();
    }

    private function resolution(?string $value, string $unit): RuleResolution
    {
        return new RuleResolution(
            ruleId: 'TEST_RULE',
            value: $value,
            unit: $unit,
            rowId: '00000000-0000-0000-0000-000000000001',
            taxYear: '2026/27',
            effectiveFrom: '2026-03-01',
            effectiveTo: '2027-02-28',
            ruleName: 'Test rule',
            sourceUrl: 'https://example.test/rule',
        );
    }
}
