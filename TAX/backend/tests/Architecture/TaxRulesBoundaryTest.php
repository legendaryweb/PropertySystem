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
        $files = $this->filesWithSuffix($this->taxBackendRoot().'/app', 'php');
        $seeder = $this->taxBackendRoot().'/database/seeders/SarsTaxRuleSeeder.php';
        if (is_file($seeder)) {
            $files[] = $seeder;
        }

        $this->assertNoViolations(
            $this->filesWithSarsLiterals($files),
            'TAX app/ (and the SARS seeder) must not hardcode SARS rates or thresholds',
        );
    }

    #[Test]
    public function the_sars_literal_scan_catches_decimal_strings_the_old_stripper_missed(): void
    {
        $probe = $this->taxBackendRoot().'/tests/Fixtures/Architecture/hardcoded-sars-value.probe.php';
        $literals = $this->sarsLiteralsIn($this->contents($probe));

        $this->assertContains("'150000.00'", $literals, 'decimal-string literal must be flagged (RF-002)');
        $this->assertContains('237100', $literals, '4+ digit integer literal must be flagged');
        $this->assertContains('7.75', $literals, 'decimal numeric literal must be flagged');
    }

    #[Test]
    public function tax_backend_never_writes_pmd_owned_tables(): void
    {
        $files = $this->filesWithSuffix($this->taxBackendRoot().'/app', 'php');

        $this->assertNoViolations(
            $this->matchingFiles('/\b(ownership_entit|bond_rate_change|bond_amortisation)\b/i', $files),
            'TAX backend must not write PMD-owned property/bond tables',
        );
    }

    #[Test]
    public function tax_rule_repository_is_the_only_reader_of_sars_tax_rules(): void
    {
        $files = $this->filesWithSuffix($this->taxBackendRoot().'/app', 'php');

        $allowed = [
            'TAX/backend/app/Models/SarsTaxRule.php',
            'TAX/backend/app/Infrastructure/TaxRules/EloquentTaxRuleRepository.php',
        ];

        $this->assertNoViolations(
            array_values(array_diff($this->matchingFiles('/\bSarsTaxRule\b/', $files), $allowed)),
            'Only EloquentTaxRuleRepository (K §4.3) may read sars_tax_rules via the SarsTaxRule model',
        );

        $this->assertNoViolations(
            array_values(array_diff($this->matchingFiles('/["\']sars_tax_rules["\']/', $files), $allowed)),
            'Only EloquentTaxRuleRepository and the SarsTaxRule model may name the sars_tax_rules table',
        );
    }

    #[Test]
    public function tax_money_columns_are_decimal_never_float(): void
    {
        $files = $this->filesWithSuffix($this->taxBackendRoot().'/database/migrations', 'php');

        // Money is a decimal string + ZAR (D §5.3); a float/double/real money
        // column silently corrupts cents at serialisation boundaries.
        $this->assertNoViolations(
            $this->matchingFiles('/->(float|double|real|decimal\s*\(\s*\d+\s*,\s*0\s*\))\(/', $files),
            'TAX migrations must not declare float/double/real (or scale-0 decimal) money columns',
        );
    }
}
