<?php

namespace App\Domain\Tax;

use DateTimeImmutable;

/**
 * Natural-person facts that change rebate and medical-credit treatment.
 * Business and trust estimates ignore these.
 */
final class TaxpayerFacts
{
    public function __construct(
        public readonly ?DateTimeImmutable $dateOfBirth,
        public readonly bool $hasDisability,
        public readonly int $medicalSchemeMemberMonths,
        public readonly int $medicalSchemeDependants,
    ) {}
}
