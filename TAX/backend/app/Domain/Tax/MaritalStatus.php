<?php

namespace App\Domain\Tax;

/**
 * ITR12 personal particulars — marital status. These are SARS form options,
 * not rates or thresholds (K §19.1 does not apply).
 */
enum MaritalStatus: string
{
    case NeverMarried = 'never_married';
    case Married = 'married';
    case Widow = 'widow';
    case DivorcedSeparated = 'divorced_separated';
}
