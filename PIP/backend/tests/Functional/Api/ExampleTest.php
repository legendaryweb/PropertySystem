<?php

namespace Tests\Functional\Api;

use Tests\Support\FunctionalTestCase;

class ExampleTest extends FunctionalTestCase
{
    /**
     * The root route redirects browsers to the SPA (Track A local gateway).
     */
    public function test_the_root_route_redirects_to_the_spa(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('http://localhost:5174');
    }
}
