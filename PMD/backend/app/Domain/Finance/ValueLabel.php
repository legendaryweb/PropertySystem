<?php

namespace App\Domain\Finance;

enum ValueLabel: string
{
    case Actual = 'ACTUAL';
    case Calculated = 'CALCULATED';
    case Projected = 'PROJECTED';
    case Assumed = 'ASSUMED';
    case Warning = 'WARNING';
    case RequiresReview = 'REQUIRES REVIEW';
}
