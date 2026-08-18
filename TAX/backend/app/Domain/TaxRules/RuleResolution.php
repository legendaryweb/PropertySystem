<?php

namespace App\Domain\TaxRules;

use JsonException;
use RuntimeException;

/**
 * The result of resolving a SARS rule: the value plus the row id that produced
 * it, so a calculation can record exactly which rule version it used (K §4.3,
 * K §16.3).
 *
 * Bare PHP — no database, HTTP, or framework access — so it stays unit-testable
 * without booting the application.
 *
 * `value` is a decimal string for scalar rules and a JSON string for structured
 * rules (bracket tables, age bands, per-member tables). The accessors below
 * convert without floating-point arithmetic; rates use basis points and money
 * uses integer cents.
 */
final class RuleResolution
{
    /**
     * @param  string|null  $value  decimal string, JSON string, or null for descriptive rules
     * @param  string  $unit  ZAR | percent | ratio | count | bracket_table
     */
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
    ) {
    }

    /**
     * Integer ZAR cents for a `ZAR` scalar (e.g. "12.34" -> 1234).
     */
    public function zarCents(): int
    {
        $this->assertUnit(['ZAR']);

        return self::decimalToInteger((string) $this->value, 2);
    }

    /**
     * Integer basis points for a `percent` scalar (e.g. "9.25" -> 925).
     */
    public function basisPoints(): int
    {
        $this->assertUnit(['percent']);

        return self::decimalToInteger((string) $this->value, 2);
    }

    /**
     * Decoded JSON for structured rules (`bracket_table`, age bands, …).
     *
     * @return array<int|string, mixed>
     */
    public function json(): array
    {
        if ($this->value === null || $this->value === '') {
            return [];
        }

        try {
            return json_decode($this->value, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new RuntimeException("SARS rule '{$this->ruleId}' carries a non-JSON value for unit '{$this->unit}'.");
        }
    }

    /**
     * Decoded bracket table (asserts the rule is a `bracket_table`).
     *
     * @return list<array{from: int, to: int|null, rate: int|float, base_amount?: int|float}>
     */
    public function bracketTable(): array
    {
        $this->assertUnit(['bracket_table']);

        return $this->json();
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

    /**
     * Parse a decimal string to a scaled integer without floating point, e.g.
     * "12.34" (scale 2) -> 1234, "9.25" (scale 2) -> 925.
     */
    private static function decimalToInteger(string $value, int $scale): int
    {
        $negative = str_starts_with($value, '-');
        $value = ltrim($value, '-');

        $parts = explode('.', $value, 2);
        $whole = $parts[0] !== '' ? $parts[0] : '0';
        $fraction = $parts[1] ?? '';

        $fraction = str_pad(substr($fraction, 0, $scale), $scale, '0');

        $scaled = (int) $whole * (10 ** $scale) + (int) $fraction;

        return $negative ? -$scaled : $scaled;
    }
}
