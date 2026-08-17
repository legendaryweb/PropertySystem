<?php

namespace Tests\Support;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Base class for integration tests: application service → repository → test
 * database, with no HTTP kernel usage.
 *
 * Enforces two safety rules:
 *   1. The connection must be a `*_testing` database (never production).
 *   2. No stray outbound HTTP requests (external services must be faked).
 */
abstract class IntegrationTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guardTestDatabase();
        Http::preventStrayRequests();
    }

    private function guardTestDatabase(): void
    {
        $connection = config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        if (! str_ends_with($database, '_testing')) {
            throw new \RuntimeException(
                "Refusing to run integration tests against database '{$database}' "
                ."(connection '{$connection}') — expected a '*_testing' database."
            );
        }

        if (config('app.env') !== 'testing') {
            throw new \RuntimeException(
                'Refusing to run integration tests outside the testing environment '
                .'(APP_ENV='.config('app.env').').'
            );
        }
    }
}
