<?php

namespace App\Domain\Registry;

final readonly class RegistryResolution
{
    public function __construct(
        public string $propertyUid,
        public bool $minted,
    ) {}
}
