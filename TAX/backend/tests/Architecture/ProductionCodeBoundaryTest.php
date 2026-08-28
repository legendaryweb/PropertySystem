<?php

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ArchitectureTestCase;

/**
 * M §10 rules 1–2: production code must not depend on the test suite, and the
 * domain layer must stay pure (no framework, no env, no side effects).
 */
final class ProductionCodeBoundaryTest extends ArchitectureTestCase
{
    #[Test]
    public function app_code_never_references_the_test_suite(): void
    {
        // Test-suite removability (M §4.5): production can be deployed without
        // the test framework present, so `app/` must never import it.
        $files = $this->filesWithSuffix($this->taxBackendRoot().'/app', 'php');

        $this->assertNoViolations(
            $this->matchingFiles('/(Tests\\\\|PHPUnit|Mockery|Faker)/', $files),
            'app/ must not reference Tests\, PHPUnit, Mockery or Faker',
        );
    }

    #[Test]
    public function domain_layer_is_pure_php(): void
    {
        // app/Domain is the deterministic calculation layer (K §5). It must not
        // touch the database, HTTP, facades or the environment, or a unit test
        // could no longer run it on bare PHP (M §2.1).
        $files = $this->filesWithSuffix($this->taxBackendRoot().'/app/Domain', 'php');

        $this->assertNoViolations(
            $this->matchingFiles(
                '/(Illuminate\\\\Database|Illuminate\\\\Http|Illuminate\\\\Support\\\\Facades|\\benv\\(|\\bDB::|Eloquent)/',
                $files,
            ),
            'app/Domain must not reference the database, HTTP, facades, env() or Eloquent',
        );
    }

    #[Test]
    public function domain_never_invokes_ocr_binaries(): void
    {
        $files = $this->filesWithSuffix($this->taxBackendRoot().'/app/Domain', 'php');

        $this->assertNoViolations(
            $this->matchingFiles('/(tesseract|pdftotext|pdftoppm|proc_open|PropertySystem\\\\Ocr)/', $files),
            'app/Domain must not call OCR binaries or PropertySystem\\Ocr; SlipIntakeService owns that',
        );
    }
}
