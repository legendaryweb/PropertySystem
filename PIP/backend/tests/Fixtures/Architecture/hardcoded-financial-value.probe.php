<?php

/**
 * Architecture probe fixture (not a test). Contains the hard-coded financial
 * literals the PIP boundary scan must catch, including a decimal *string* that
 * a comment/string-stripping scanner would miss (RF-007).
 */

namespace App\Domain\Financial;

final class HardcodedFinancialValueProbe
{
    public const TRANSFER_DUTY_THRESHOLD = 1210000;

    public const CONVEYANCING_FEE = '8500.00';
}
