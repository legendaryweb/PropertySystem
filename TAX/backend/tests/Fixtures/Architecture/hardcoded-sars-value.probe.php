<?php

/**
 * Architecture probe fixture (not a test). Contains the hard-coded SARS
 * literals the boundary scan must catch, including a decimal *string* that a
 * comment/string-stripping scanner would miss (RF-002).
 */

namespace App\Domain\TaxRules;

final class HardCodedSarsValueProbe
{
    public const EXEMPTION = '150000.00';

    public const FIRST_BRACKET = 237100;

    public const OFFICIAL_RATE = 7.75;
}
