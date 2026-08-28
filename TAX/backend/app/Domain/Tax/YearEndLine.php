<?php

namespace App\Domain\Tax;

/**
 * One confirmed money fact the year-end engine may add up. The engine never
 * sees proposed or rejected lines.
 */
final class YearEndLine
{
    public function __construct(
        public readonly string $code,
        public readonly LineDirection $direction,
        public readonly int $amountCents,
        public readonly bool $deductible,
    ) {}
}
