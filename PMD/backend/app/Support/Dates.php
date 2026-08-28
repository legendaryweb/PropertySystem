<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

final class Dates
{
    public static function immutable(DateTimeInterface|string $value): DateTimeImmutable
    {
        if ($value instanceof DateTimeImmutable) {
            return $value;
        }
        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value);
        }
        if ($value === '') {
            throw new InvalidArgumentException('A calendar date is required.');
        }

        return new DateTimeImmutable($value);
    }

    public static function iso(DateTimeInterface|string|null $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return $value;
    }
}
