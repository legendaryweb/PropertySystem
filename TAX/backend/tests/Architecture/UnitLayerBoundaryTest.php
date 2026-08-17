<?php

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ArchitectureTestCase;

/**
 * M §10 rule 3: Unit tests run on bare PHP — no Laravel boot, no database, no
 * environment. Anything that pulls those in is an integration/functional test
 * and belongs in the slower suites.
 */
final class UnitLayerBoundaryTest extends ArchitectureTestCase
{
    #[Test]
    public function unit_tests_never_boot_laravel_or_the_database(): void
    {
        $files = $this->filesWithSuffix($this->taxBackendRoot().'/tests/Unit', 'php');

        // Tests\TestCase is the Laravel base (tests/TestCase.php); any of the
        // Illuminate\Foundation\Testing traits boot the framework or database.
        $this->assertNoViolations(
            $this->matchingFiles('/(Tests\\\\TestCase|Illuminate\\\\Foundation\\\\Testing)/', $files),
            'tests/Unit must not extend Tests\TestCase or use Illuminate\Foundation\Testing traits',
        );
    }

    #[Test]
    public function unit_tests_do_not_reference_database_env_vars(): void
    {
        $files = $this->filesWithSuffix($this->taxBackendRoot().'/tests/Unit', 'php');

        $this->assertNoViolations(
            $this->matchingFiles('/\bDB_[A-Z_]+\b/', $files),
            'tests/Unit must not name DB_* environment variables',
        );
    }
}
