<?php

namespace App\Domain\Tax;

final class ProposedLine
{
    public function __construct(
        public readonly string $code,
        public readonly LineDirection $direction,
        public readonly int $amountCents,
        public readonly ?string $supplier,
    ) {}
}
