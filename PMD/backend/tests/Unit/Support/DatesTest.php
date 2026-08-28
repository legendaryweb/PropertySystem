<?php

namespace Tests\Unit\Support;

use App\Support\Dates;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class DatesTest extends UnitTestCase
{
    #[Test]
    public function iso_returns_the_calendar_date_in_ymd(): void
    {
        $this->assertSame(
            '2026-01-31',
            Dates::iso(new DateTimeImmutable('2026-01-31T15:04:05+02:00')),
        );
    }

    #[Test]
    public function immutable_preserves_an_already_immutable_instant(): void
    {
        $source = new DateTimeImmutable('2026-01-15T00:00:00+02:00');
        $this->assertSame($source->format(DateTimeImmutable::ATOM), Dates::immutable($source)->format(DateTimeImmutable::ATOM));
    }

    #[Test]
    public function immutable_parses_an_iso_date_string(): void
    {
        $this->assertSame('2026-01-15', Dates::immutable('2026-01-15')->format('Y-m-d'));
    }

    #[Test]
    public function immutable_rejects_an_empty_string(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Dates::immutable('');
    }
}
