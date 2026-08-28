<?php

namespace App\Domain\Tax;

/**
 * The borrower side of a shareholder/director loan (K §10). Determines which
 * SARS income-tax rate the scenario engine applies to the interest expense —
 * company or trust. The rate itself is resolved from the repository, never
 * hard-coded (K §19.1).
 */
enum BorrowerType: string
{
    case Company = 'company';
    case Trust = 'trust';
}
