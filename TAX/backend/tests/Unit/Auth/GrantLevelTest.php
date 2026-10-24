<?php

namespace Tests\Unit\Auth;

use App\Domain\Auth\GrantLevel;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class GrantLevelTest extends UnitTestCase
{
    #[Test]
    public function owner_meets_every_required_level(): void
    {
        $this->assertTrue(GrantLevel::Owner->atLeast(GrantLevel::View));
        $this->assertTrue(GrantLevel::Owner->atLeast(GrantLevel::Integrate));
        $this->assertTrue(GrantLevel::Owner->atLeast(GrantLevel::Admin));
        $this->assertTrue(GrantLevel::Owner->atLeast(GrantLevel::Owner));
    }

    #[Test]
    public function view_meets_only_view(): void
    {
        $this->assertTrue(GrantLevel::View->atLeast(GrantLevel::View));
        $this->assertFalse(GrantLevel::View->atLeast(GrantLevel::Integrate));
        $this->assertFalse(GrantLevel::View->atLeast(GrantLevel::Admin));
        $this->assertFalse(GrantLevel::View->atLeast(GrantLevel::Owner));
    }

    #[Test]
    public function integrate_is_strictly_between_view_and_admin(): void
    {
        $this->assertTrue(GrantLevel::Integrate->atLeast(GrantLevel::View));
        $this->assertTrue(GrantLevel::Integrate->atLeast(GrantLevel::Integrate));
        $this->assertFalse(GrantLevel::Integrate->atLeast(GrantLevel::Admin));
        $this->assertTrue(GrantLevel::Admin->atLeast(GrantLevel::Integrate));
    }

    #[Test]
    public function from_stored_accepts_the_enum_and_its_string_value(): void
    {
        $this->assertSame(GrantLevel::Owner, GrantLevel::fromStored(GrantLevel::Owner));
        $this->assertSame(GrantLevel::Admin, GrantLevel::fromStored('admin'));
        $this->assertSame(GrantLevel::View, GrantLevel::fromStored('view'));
    }

    #[Test]
    public function from_stored_returns_null_for_missing_or_non_string_values(): void
    {
        $this->assertNull(GrantLevel::fromStored(null));
        $this->assertNull(GrantLevel::fromStored(1));
        $this->assertNull(GrantLevel::fromStored(0));
        $this->assertNull(GrantLevel::fromStored('1'));
        $this->assertNull(GrantLevel::fromStored('nope'));
    }
}
