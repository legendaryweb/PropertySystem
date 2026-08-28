<?php

namespace Tests\Support;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Base class for functional/API tests: a real HTTP request traverses routing,
 * authentication, middleware, validation, controller and service. The
 * application under test is never mocked; only true externals are faked.
 */
abstract class FunctionalTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }
}
