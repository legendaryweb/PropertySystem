<?php

namespace Tests\Support;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Base class for functional/API tests: a real HTTP request traverses routing,
 * authentication, middleware, validation, controller and service. The
 * application under test is never mocked; only true externals are faked.
 *
 * Inherits GuardsTestDatabase from Tests\TestCase — RefreshDatabase must never
 * run against live pip/pmd/tax.
 */
abstract class FunctionalTestCase extends TestCase
{
    use RefreshDatabase;

    /**
     * K §3.1 / D §6: an ungranted id is invisible. Direct access 404s with the
     * standard envelope — never 403, which would confirm the row exists.
     *
     * @param  array<string, mixed>  $data
     */
    protected function assertInvisible(string $method, string $uri, array $data = []): TestResponse
    {
        $response = match (strtoupper($method)) {
            'GET' => $this->getJson($uri),
            'POST' => $this->postJson($uri, $data),
            'PATCH' => $this->patchJson($uri, $data),
            'PUT' => $this->putJson($uri, $data),
            'DELETE' => $this->deleteJson($uri),
            default => throw new \InvalidArgumentException("Unsupported method {$method}"),
        };

        $response->assertNotFound()
            ->assertJsonPath('code', 'not_found')
            ->assertJsonPath('message', 'Not found.');

        return $response;
    }
}
