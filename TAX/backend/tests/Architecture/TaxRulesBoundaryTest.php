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
        // repository. The documented values must never appear as literals in
        // TAX production code.
        $files = $this->filesWithSuffix($this->taxBackendRoot().'/app', 'php');

        $this->assertNoViolations(
            $this->matchingFiles(
                '/\b(105000|127500|142500|150000|23800)\b|\b(7\.75|0\.0775)\b/',
                $files,
            ),
            'TAX backend must not hardcode SARS rates or thresholds',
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
}
