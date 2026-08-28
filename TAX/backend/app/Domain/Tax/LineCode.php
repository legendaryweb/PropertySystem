<?php

namespace App\Domain\Tax;

/**
 * One row of the versioned SARS-shaped line catalogue. Codes are data, never
 * `if (donation > …)` branches in application code.
 *
 * @phpstan-type ProfileType 'personal'|'business'|'trust'
 */
final class LineCode
{
    /**
     * @param  list<ProfileType>  $profileTypes
     */
    public function __construct(
        public readonly string $code,
        public readonly LineDirection $direction,
        public readonly bool $deductible,
        public readonly string $category,
        public readonly string $label,
        public readonly array $profileTypes,
        public readonly string $itr12Section,
    ) {}

    public function allowedFor(string $profileType): bool
    {
        return in_array($profileType, $this->profileTypes, true);
    }
}
