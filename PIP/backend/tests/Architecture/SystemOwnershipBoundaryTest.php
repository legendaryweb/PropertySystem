<?php

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ArchitectureTestCase;

/**
 * M §10 rules 4–7: ownership boundaries across PIP / PMD / TAX / DS (C §6.3).
 *
 * TAX has a full backend (Phases 6.0–6.2), so its scans are active and assert
 * a non-empty scan set. PMD and DS are still frontend shells (Phases 5.0 and
 * 7.0), so their scans are skipped explicitly until their backends exist —
 * never silently vacuous (RF-016). The cross-system policy rules are shared
 * with TAX's own suite via the canonical BoundaryPolicy class (RF-015).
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
        // TAX production code. Same scanner and scope as TAX's own gate, so
        // the two cannot drift (RF-015).
        $dir = $this->projectRoot().'/TAX/backend/app';
        $appFiles = $this->filesWithSuffix($dir, 'php');

        $this->requireActiveScan($appFiles, $dir, 'TAX', 'Phase 6.0');

        $files = $appFiles;
        $seeder = $this->projectRoot().'/TAX/backend/database/seeders/SarsTaxRuleSeeder.php';
        if (is_file($seeder)) {
            $files[] = $seeder;
        }

        $this->assertNoViolations(
            $this->filesWithSarsLiterals($files),
            'TAX backend must not hardcode SARS rates or thresholds',
        );
    }

    #[Test]
    public function pmd_backend_never_decides_tax(): void
    {
        // L §15.2: PMD decides no tax question. Its code must not contain tax
        // concepts.
        $dir = $this->projectRoot().'/PMD/backend/app';
        $files = $this->filesWithSuffix($dir, 'php');

        $this->requireActiveScan($files, $dir, 'PMD', 'Phase 5.0');

        $this->assertNoViolations(
            $this->matchingFiles(\BoundaryPolicy::PMD_TAX_DECISIONS, $files),
            'PMD backend must not reference deductibility, section 7C, SARS or donations',
        );
    }

    #[Test]
    public function tax_backend_never_writes_pmd_owned_tables(): void
    {
        // C §3.2: bonds, rate changes and ownership entities are PMD's source of
        // truth. TAX consumes figures, it never writes the tables.
        $dir = $this->projectRoot().'/TAX/backend/app';
        $files = $this->filesWithSuffix($dir, 'php');

        $this->requireActiveScan($files, $dir, 'TAX', 'Phase 6.0');

        $this->assertNoViolations(
            $this->matchingFiles(\BoundaryPolicy::PMD_OWNED_TABLES, $files),
            'TAX backend must not write PMD-owned property/bond tables',
        );
    }

    #[Test]
    public function ds_backend_persists_no_financial_fact(): void
    {
        // C §3.2: DS combines figures, it does not create them. Its migrations
        // must not define financial columns.
        $dir = $this->projectRoot().'/DS/backend';
        $files = $this->filesWithSuffix($dir, 'php');

        $this->requireActiveScan($files, $dir, 'DS', 'Phase 7.0');

        $this->assertNoViolations(
            $this->matchingFiles(\BoundaryPolicy::DS_FINANCIAL_COLUMNS, $files),
            'DS backend must not persist financial columns',
        );
    }
}
