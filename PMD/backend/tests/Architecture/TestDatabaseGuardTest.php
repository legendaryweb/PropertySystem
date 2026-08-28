<?php

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ArchitectureTestCase;

final class TestDatabaseGuardTest extends ArchitectureTestCase
{
    #[Test]
    public function laravel_test_case_uses_the_testing_database_guard(): void
    {
        $path = $this->pmdBackendRoot().'/tests/TestCase.php';
        $this->assertFileExists($path);
        $this->assertStringContainsString(
            'GuardsTestDatabase',
            $this->contents($path),
            'Tests\TestCase must use GuardsTestDatabase so Functional tests cannot hit live pmd',
        );
        $this->assertStringContainsString(
            'beforeRefreshingDatabase',
            $this->contents($path),
            'The guard must run before RefreshDatabase migrates',
        );
    }

    #[Test]
    public function functional_and_integration_bases_extend_the_guarded_test_case(): void
    {
        foreach ([
            $this->pmdBackendRoot().'/tests/Support/FunctionalTestCase.php',
            $this->pmdBackendRoot().'/tests/Support/IntegrationTestCase.php',
        ] as $path) {
            $this->assertFileExists($path);
            $this->assertStringContainsString(
                'extends TestCase',
                $this->contents($path),
                $this->relative($path).' must extend Tests\TestCase (which owns the DB guard)',
            );
        }
    }
}
