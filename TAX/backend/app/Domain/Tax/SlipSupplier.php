<?php

namespace App\Domain\Tax;

final class SlipSupplier
{
    /**
     * @param  list<string>  $aliases
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly SlipKind $kind,
        public readonly array $aliases,
    ) {}
}
