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
 *   1. The connection must be a `*_testing` database (never production) —
 *      inherited from Tests\TestCase via GuardsTestDatabase.
 *   2. No stray outbound HTTP requests (external services must be faked).
 */
abstract class IntegrationTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }
}
