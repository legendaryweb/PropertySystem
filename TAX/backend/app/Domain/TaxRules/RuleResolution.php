<?php

namespace App\Domain\TaxRules;

use JsonException;
use RuntimeException;

/**
 * The result of resolving a SARS rule: the value plus the row id that produced
 * it, so a calculation can record exactly which rule version it used (K §4.3,
 * K §16.3).
 *
 * Bare PHP — no database, HTTP, or framework access.
 *
 * Scales (explicit, not conventional):
 * - `ZAR` scalars: decimal rand strings → integer cents (2 d.p.)
 * - `percent` scalars: decimal percent strings → integer basis points (2 d.p.)
 * - `bracket_table` `from`/`to`/`base_amount`: whole rands as SARS publishes them
 * - `bracket_table` `rate`: integer percent (18 = 18%)
 * - `age_band_table` / `per_member_table` values: decimal rand strings
 */
final class RuleResolution
{
    public function __construct(
        public readonly string $ruleId,
        public readonly ?string $value,
        public readonly string $unit,
        public readonly string $rowId,
        public readonly ?string $taxYear,
        public readonly string $effectiveFrom,
        public readonly ?string $effectiveTo,
        public readonly string $ruleName,
        public readonly ?string $sourceUrl,
    ) {}

    /**
     * Integer ZAR cents for a `ZAR` scalar (e.g. "12.34" → 1234).
     */
    public function zarCents(): int
    {
        $this->assertUnit([RuleUnit::Zar->value]);

        return self::decimalToInteger($this->requireDecimalString(), 2);
    }

    /**
     * Whole-number `count` (age thresholds, member counts). Refuses a
     * fractional string rather than silently truncating.
     */
    public function countValue(): int
    {
        $this->assertUnit([RuleUnit::Count->value]);

        $raw = $this->requireDecimalString();
        if (str_contains($raw, '.')) {
            throw new RuntimeException(
                "SARS rule '{$this->ruleId}' count value '{$raw}' is not a whole number."
            );
        }

        return (int) $raw;
    }

    /**
     * Integer basis points for a `percent` scalar (e.g. "9.25" → 925).
     */
    public function basisPoints(): int
    {
        $this->assertUnit([RuleUnit::Percent->value]);

        return self::decimalToInteger($this->requireDecimalString(), 2);
    }

    /**
     * Decoded JSON for structured rules. Null/blank throws — an empty table is
     * not a legal SARS value (K §4.3).
     *
     * @return array<int|string, mixed>
     */
    public function json(): array
    {
        if ($this->value === null || $this->value === '') {
            throw new RuntimeException(
                "SARS rule '{$this->ruleId}' has no JSON value for unit '{$this->unit}'."
            );
        }

        try {
            $decoded = json_decode($this->value, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new RuntimeException(
                "SARS rule '{$this->ruleId}' carries a non-JSON value for unit '{$this->unit}'."
            );
        }

        if (! is_array($decoded)) {
            throw new RuntimeException(
                "SARS rule '{$this->ruleId}' carries a non-JSON value for unit '{$this->unit}'."
            );
        }

        return $decoded;
    }

    /**
     * Progressive bracket table. `from`/`to`/`base_amount` are whole rands.
     *
     * @return list<array{from: int, to: int|null, rate: int, base_amount: int}>
     */
    public function bracketTable(): array
    {
        $this->assertUnit([RuleUnit::BracketTable->value]);

        $decoded = $this->json();
        if (! array_is_list($decoded) || $decoded === []) {
            throw new RuntimeException(
                "SARS rule '{$this->ruleId}' unit 'bracket_table' is not a non-empty list of brackets."
            );
        }

        $table = [];
        foreach ($decoded as $index => $band) {
            if (! is_array($band) || ! isset($band['from'], $band['rate'], $band['base_amount'])) {
                throw new RuntimeException(
                    "SARS rule '{$this->ruleId}' bracket {$index} is missing from/rate/base_amount."
                );
            }
            $table[] = [
                'from' => (int) $band['from'],
                'to' => array_key_exists('to', $band) && $band['to'] !== null ? (int) $band['to'] : null,
                'rate' => (int) $band['rate'],
                'base_amount' => (int) $band['base_amount'],
            ];
        }

        return $table;
    }

    /**
     * Age-banded amounts keyed `under_65` / `65_and_over` (decimal rand strings).
     *
     * @return array{under_65: string, '65_and_over': string}
     */
    public function ageBandTable(): array
    {
        $this->assertUnit([RuleUnit::AgeBandTable->value]);

        $decoded = $this->json();
        foreach (['under_65', '65_and_over'] as $key) {
            if (! isset($decoded[$key]) || ! is_string($decoded[$key])) {
                throw new RuntimeException(
                    "SARS rule '{$this->ruleId}' age_band_table is missing decimal string '{$key}'."
                );
            }
        }

        return [
            'under_65' => $decoded['under_65'],
            '65_and_over' => $decoded['65_and_over'],
        ];
    }

    /**
     * Per-member monthly credits (decimal rand strings).
     *
     * @return array{main_member: string, first_dependant: string, additional_dependant: string}
     */
    public function perMemberTable(): array
    {
        $this->assertUnit([RuleUnit::PerMemberTable->value]);

        $decoded = $this->json();
        foreach (['main_member', 'first_dependant', 'additional_dependant'] as $key) {
            if (! isset($decoded[$key]) || ! is_string($decoded[$key])) {
                throw new RuntimeException(
                    "SARS rule '{$this->ruleId}' per_member_table is missing decimal string '{$key}'."
                );
            }
        }

        return [
            'main_member' => $decoded['main_member'],
            'first_dependant' => $decoded['first_dependant'],
            'additional_dependant' => $decoded['additional_dependant'],
        ];
    }

    /**
     * The published PIT band covering `$taxableIncomeCents`. Cents are floored
     * to whole rands to match SARS's whole-rand brackets (K §4.3).
     *
     * @return array{from: int, to: int|null, rate: int, base_amount: int}
     */
    public function matchingBracket(int $taxableIncomeCents): array
    {
        $rands = intdiv($taxableIncomeCents, 100);

        foreach ($this->bracketTable() as $band) {
            $to = $band['to'];
            if ($rands >= $band['from'] && ($to === null || $rands <= $to)) {
                return $band;
            }
        }

        throw new RuntimeException(
            "SARS rule '{$this->ruleId}' has no bracket covering {$rands} rands "
            ."(from {$this->taxYear} row {$this->rowId})."
        );
    }

    /**
     * @param  list<string>  $allowed
     */
    private function assertUnit(array $allowed): void
    {
        if (! in_array($this->unit, $allowed, true)) {
            throw new RuntimeException(
                "SARS rule '{$this->ruleId}' has unit '{$this->unit}', expected ".implode('|', $allowed).'.'
            );
        }
    }

    private function requireDecimalString(): string
    {
        if ($this->value === null || $this->value === '') {
            throw new RuntimeException(
                "SARS rule '{$this->ruleId}' has no value; refusing to default to 0."
            );
        }

        if (preg_match('/^-?\d+(\.\d+)?$/', $this->value) !== 1) {
            throw new RuntimeException(
                "SARS rule '{$this->ruleId}' value '{$this->value}' is not a decimal string."
            );
        }

        return $this->value;
    }

    /**
     * Parse a decimal string to a scaled integer without floating point.
     */
    private static function decimalToInteger(string $value, int $scale): int
    {
        $negative = str_starts_with($value, '-');
        $value = ltrim($value, '-');

        $parts = explode('.', $value, 2);
        $whole = $parts[0] !== '' ? $parts[0] : '0';
        $fraction = $parts[1] ?? '';

        if (strlen($fraction) > $scale) {
            throw new RuntimeException(
                "Decimal '{$value}' has more than {$scale} decimal places."
            );
        }

        $fraction = str_pad($fraction, $scale, '0');
        $scaled = (int) $whole * (10 ** $scale) + (int) $fraction;

        return $negative ? -$scaled : $scaled;
    }
}
