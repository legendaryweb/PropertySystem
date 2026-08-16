<?php

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ArchitectureTestCase;

/**
 * M §10 rules 4–7: ownership boundaries across PIP / PMD / TAX / DS (C §6.3).
 *
 * PMD, TAX and DS currently exist only as frontend shells with no `backend/app`
 * directory, so the cross-system scans are vacuous today and activate the
 * moment those backends are created in Phases 5.0 / 6.0 / 7.0.
 */
final class SystemOwnershipBoundaryTest extends ArchitectureTestCase
{
    #[Test]
    public function pip_never_mints_property_uid_outside_the_registry(): void
    {
        // property_uid is the registry's source of truth (E §3.6). Only the
        // registry service may generate one; every other PIP component resolves
        // it through RegistryResolver.
        $files = $this->filesWithSuffix($this->pipBackendRoot().'/app', 'php');
        $files = array_values(array_filter(
            $files,
            fn (string $f): bool => ! str_contains($f, '/Services/Registry/'),
        ));

        $this->assertNoViolations(
            $this->matchingFiles(
                '/\bproperty_uid\b[^\n]*\b(uuid|uniqid|random_bytes|Str::|bin2hex)\b/i',
                $files,
            ),
            'only app/Services/Registry may mint property_uid',
        );
    }

    #[Test]
    public function tax_backend_never_hardcodes_a_sars_value(): void
    {
        // K §19.1: every rate and threshold resolves through the rule
        // repository. The documented values must never appear as literals in
        // TAX production code.
        $files = $this->filesWithSuffix($this->projectRoot().'/TAX/backend/app', 'php');

        $this->assertNoViolations(
            $this->matchingFiles(
                '/\b(105000|127500|142500|150000|23800)\b|\b(7\.75|0\.0775)\b/',
                $files,
            ),
            'TAX backend must not hardcode SARS rates or thresholds',
        );
    }

    #[Test]
    public function pmd_backend_never_decides_tax(): void
    {
        // L §15.2: PMD decides no tax question. Its code must not contain tax
        // concepts.
        $files = $this->filesWithSuffix($this->projectRoot().'/PMD/backend/app', 'php');

        $this->assertNoViolations(
            $this->matchingFiles('/\b(deduct|section.?7c|sars|donation)\b/i', $files),
            'PMD backend must not reference deductibility, section 7C, SARS or donations',
        );
    }

    #[Test]
    public function tax_backend_never_writes_pmd_owned_tables(): void
    {
        // C §3.2: bonds, rate changes and ownership entities are PMD's source of
        // truth. TAX consumes figures, it never writes the tables.
        $files = $this->filesWithSuffix($this->projectRoot().'/TAX/backend/app', 'php');

        $this->assertNoViolations(
            $this->matchingFiles('/\b(ownership_entit|bond_rate_change|bond_amortisation)\b/i', $files),
            'TAX backend must not write PMD-owned property/bond tables',
        );
    }

    #[Test]
    public function ds_backend_persists_no_financial_fact(): void
    {
        // C §3.2: DS combines figures, it does not create them. Its migrations
        // must not define financial columns.
        $files = $this->filesWithSuffix($this->projectRoot().'/DS/backend', 'php');

        $this->assertNoViolations(
            $this->matchingFiles('/->(decimal|float|double)\(\s*[\'"](amount|price|balance|interest|rental|cash_flow|value)/', $files),
            'DS backend must not persist financial columns',
        );
    }
}
