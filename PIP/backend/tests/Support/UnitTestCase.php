<?php

namespace Tests\Support;

use PHPUnit\Framework\TestCase;

/**
 * Base class for fast, isolated unit tests.
 *
 * Unit tests must not boot Laravel, touch a database, open a socket, or read
 * the clock without injection. They run on bare PHP with no extensions.
 */
abstract class UnitTestCase extends TestCase
{
    //
}
