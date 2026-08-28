<?php

namespace Tests\Unit\TaxRules;

use App\Domain\TaxRules\RuleResolution;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\Support\UnitTestCase;

/**
 * The value object must convert decimal strings to integer cents / basis
 * points without floating-point arithmetic (M §7.2, K §4.3). Bare PHP.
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
    public function zar_cents_refuses_a_null_value_instead_of_defaulting_to_zero(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("SARS rule 'TEST_RULE' has no value; refusing to default to 0.");

        $this->resolution(null, 'ZAR')->zarCents();
    }

    #[Test]
    public function zar_cents_refuses_garbage_instead_of_casting_to_zero(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("SARS rule 'TEST_RULE' value 'abcdef' is not a decimal string.");

        $this->resolution('abcdef', 'ZAR')->zarCents();
    }

    #[Test]
    public function json_refuses_a_null_value_instead_of_returning_an_empty_array(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("SARS rule 'TEST_RULE' has no JSON value for unit 'ratio'.");

        $this->resolution(null, 'ratio')->json();
    }

    #[Test]
    public function age_band_table_returns_the_named_keys(): void
    {
        $stored = '{"under_65":"23800.00","65_and_over":"34500.00"}';

        $this->assertSame(
            ['under_65' => '23800.00', '65_and_over' => '34500.00'],
            $this->resolution($stored, 'age_band_table')->ageBandTable(),
        );
    }

    #[Test]
    public function bracket_table_rejects_an_age_band_shape(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("SARS rule 'TEST_RULE' unit 'bracket_table' is not a non-empty list of brackets.");

        $this->resolution('{"under_65":"23800.00"}', 'bracket_table')->bracketTable();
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
    public function matching_bracket_floors_cents_to_whole_rands(): void
    {
        $stored = '[{"from":0,"to":245100,"rate":18,"base_amount":0},{"from":245101,"to":null,"rate":26,"base_amount":44118}]';
        $band = $this->resolution($stored, 'bracket_table')->matchingBracket(24_510_050);

        $this->assertSame(0, $band['from']);
        $this->assertSame(18, $band['rate']);
    }

    #[Test]
    public function matching_bracket_throws_when_no_band_covers_the_income(): void
    {
        $stored = '[{"from":100,"to":200,"rate":18,"base_amount":0}]';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("SARS rule 'TEST_RULE' has no bracket covering 0 rands");

        $this->resolution($stored, 'bracket_table')->matchingBracket(0);
    }

    #[Test]
    public function per_member_table_returns_the_named_keys(): void
    {
        $stored = '{"main_member":"376.00","first_dependant":"376.00","additional_dependant":"254.00"}';

        $this->assertSame(
            [
                'main_member' => '376.00',
                'first_dependant' => '376.00',
                'additional_dependant' => '254.00',
            ],
            $this->resolution($stored, 'per_member_table')->perMemberTable(),
        );
    }

    #[Test]
    public function age_band_table_rejects_a_bracket_list(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("SARS rule 'TEST_RULE' has unit 'bracket_table', expected age_band_table.");

        $this->resolution('[{"from":0,"to":1,"rate":18,"base_amount":0}]', 'bracket_table')->ageBandTable();
    }

    #[Test]
    public function bracket_table_rejects_a_scalar_unit(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("SARS rule 'TEST_RULE' has unit 'ZAR', expected bracket_table.");

        $this->resolution('1.00', 'ZAR')->bracketTable();
    }

    #[Test]
    public function count_value_returns_a_whole_number(): void
    {
        $this->assertSame(65, $this->resolution('65', 'count')->countValue());
    }

    #[Test]
    public function count_value_refuses_a_fraction(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("SARS rule 'TEST_RULE' count value '65.5' is not a whole number.");

        $this->resolution('65.5', 'count')->countValue();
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
