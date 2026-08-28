<?php

namespace App\Domain\Period;

use App\Domain\Finance\PeriodKind;
use App\Domain\Finance\ValueLabel;
use DateTimeImmutable;

/**
 * Materialises a monthly financial period and records supersession without
 * mutating the superseded snapshot (L §11.2, §12).
 */
final readonly class PeriodSnapshot
{
    /**
     * @param  array<string, int>  $figures
     * @param  list<string>  $assumptionIds
     */
    public function __construct(
        public DateTimeImmutable $periodOn,
        public PeriodKind $kind,
        public ValueLabel $label,
        public array $figures,
        public array $assumptionIds,
        public string $engineVersion,
        public ?string $id = null,
        public ?string $supersededBy = null,
    ) {}
}
