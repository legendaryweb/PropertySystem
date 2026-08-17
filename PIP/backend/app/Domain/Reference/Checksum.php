<?php

namespace App\Domain\Reference;

use BackedEnum;
use DateTimeInterface;
use UnitEnum;

/**
 * Canonical, deterministic digest of an entity's material fields
 * (deliverable E §4.1). The digest is `sha256:<hex>` over a canonical JSON
 * serialisation, so two processes computing it from the same values always
 * agree, regardless of field insertion order.
 *
 * A consumer comparing a stored checksum against a fresh one gets three
 * outcomes — same (nothing changed), different (source changed materially),
 * or a missing source (orphan). The owning system defines *which* fields are
 * material; this class only defines *how* they are hashed.
 */
final class Checksum
{
    /**
     * @param  array<string, mixed>  $fields  material fields keyed by name
     */
    public static function for(array $fields): string
    {
        $canonical = self::normalise($fields);

        return 'sha256:'.hash('sha256', json_encode(
            $canonical,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR,
        ));
    }

    /**
     * Recursively sort keys and coerce values to a stable, type-preserving
     * form. Key order never influences the digest; value types never change
     * behind the caller's back (money is already a decimal string, integers
     * stay integers, dates serialise to a fixed format).
     *
     * @return array<string, mixed>|scalar|null
     */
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
