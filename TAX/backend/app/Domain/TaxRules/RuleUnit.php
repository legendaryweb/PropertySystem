<?php

namespace App\Domain\TaxRules;

/**
 * Shape of a stored SARS rule value (K §4.1, extended).
 *
 * K lists `ZAR | percent | ratio | count | bracket_table`. Age-banded
 * exemptions and per-member medical credits are not progressive brackets, so
 * this enum adds `age_band_table` and `per_member_table` rather than overloading
 * `bracket_table` (RF-019).
 */
enum RuleUnit: string
{
    case Zar = 'ZAR';
    case Percent = 'percent';
    case Ratio = 'ratio';
    case Count = 'count';
    case BracketTable = 'bracket_table';
    case AgeBandTable = 'age_band_table';
    case PerMemberTable = 'per_member_table';

    public function isStructured(): bool
    {
        return match ($this) {
            self::BracketTable, self::AgeBandTable, self::PerMemberTable => true,
            default => false,
        };
    }
}
