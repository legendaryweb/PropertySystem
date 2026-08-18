<?php

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ArchitectureTestCase;

/**
 * M §10 rules 4–6 (TAX side): SARS values are data, never literals; TAX never
 * writes PMD-owned tables (K §19.1, C §3.2).
 */
final class TaxRulesBoundaryTest extends ArchitectureTestCase
{
    #[Test]
    public function tax_backend_never_hardcodes_a_sars_value(): void
    {
        // K §19.1: every rate and threshold resolves through the rule
        // repository. Comments and string literals are stripped first so
        // docblock examples (e.g. `150000`, `9.25`) never false-positive; what
        // remains must not contain a bare numeric literal that could be a SARS
        // value — any integer of 4+ digits or any decimal.
        $files = $this->filesWithSuffix($this->taxBackendRoot().'/app', 'php');

        $this->assertNoViolations(
            $this->matchingCodeFiles('/\b\d{4,}\b|\b\d+\.\d+\b/', $files),
            'TAX backend must not hardcode SARS rates or thresholds as code literals',
        );
    }

    #[Test]
    public function tax_backend_never_writes_pmd_owned_tables(): void
    {
        // C §3.2: bonds, rate changes and ownership entities are PMD's source of
        // truth. TAX consumes figures, it never writes the tables.
        $files = $this->filesWithSuffix($this->taxBackendRoot().'/app', 'php');

        $this->assertNoViolations(
            $this->matchingFiles('/\b(ownership_entit|bond_rate_change|bond_amortisation)\b/i', $files),
            'TAX backend must not write PMD-owned property/bond tables',
        );
    }

    #[Test]
    public function tax_rule_repository_is_the_only_reader_of_sars_tax_rules(): void
    {
        // K §4.3: `TaxRuleRepository` is the only reader of `sars_tax_rules`.
        // No other production class may reach for the `SarsTaxRule` model or
        // the table by name (e.g. `DB::table('sars_tax_rules')`).
        $files = $this->filesWithSuffix($this->taxBackendRoot().'/app', 'php');

        $allowed = [
            'TAX/backend/app/Domain/TaxRules/TaxRuleRepository.php',
            'TAX/backend/app/Models/SarsTaxRule.php',
        ];

        $this->assertNoViolations(
            array_values(array_diff($this->matchingFiles('/\bSarsTaxRule\b/', $files), $allowed)),
            'Only TaxRuleRepository (K §4.3) may read sars_tax_rules via the SarsTaxRule model',
        );

        $this->assertNoViolations(
            array_values(array_diff($this->matchingFiles('/["\']sars_tax_rules["\']/', $files), $allowed)),
            'Only TaxRuleRepository (K §4.3) and the SarsTaxRule model may name the sars_tax_rules table',
        );
    }
}
