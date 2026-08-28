<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Support\GuardsTestDatabase;

abstract class TestCase extends BaseTestCase
{
    use GuardsTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guardTestDatabase();
    }

    /**
     * RefreshDatabase migrates before the child setUp() body runs. Abort here
     * so a mis-pointed connection never receives migrate / transactions.
     */
    protected function beforeRefreshingDatabase()
    {
        $this->guardTestDatabase();
    }
}
