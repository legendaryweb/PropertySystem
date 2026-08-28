<?php

namespace App\Domain\Tax;

/**
 * Direction of a shareholder/director loan movement (K §11.1).
 *
 * An advance increases outstanding principal; a repayment reduces it. The two
 * are never netted against one another — a re-advance must increase principal
 * rather than be absorbed into a repayment (K §19.2 boundary matrix).
 */
enum LoanMovementType: string
{
    case Advance = 'advance';
    case Repayment = 'repayment';
}
