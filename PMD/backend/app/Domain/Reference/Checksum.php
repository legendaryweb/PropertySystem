<?php

namespace App\Domain\Reference;

use BackedEnum;
use DateTimeInterface;
use UnitEnum;

final class Checksum
{
    /**
     * @param  array<string, mixed>  $fields
     */
    public static function for(array $fields): string
    {
        $canonical = self::normalise($fields);

        return 'sha256:'.hash('sha256', json_encode(
            $canonical,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR,
        ));
    }

    public static function hex(string $prefixed): string
    {
        return str_starts_with($prefixed, 'sha256:') ? substr($prefixed, 7) : $prefixed;
    }

    private static function normalise(mixed $value): mixed
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d\TH:i:s\Z');
        }

        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        if (is_array($value)) {
            ksort($value);

            return array_map(self::normalise(...), $value);
        }

        if (is_object($value)) {
            $value = (array) $value;
            ksort($value);

            return array_map(self::normalise(...), $value);
        }

        return $value;
    }
}
