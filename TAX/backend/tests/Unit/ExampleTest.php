<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class ExampleTest extends UnitTestCase
{
    #[Test]
    public function the_test_harness_runs_on_bare_php(): void
    {
        $this->assertTrue(true);
    }
}
