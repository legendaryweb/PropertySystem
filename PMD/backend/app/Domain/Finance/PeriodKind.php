<?php

namespace App\Domain\Finance;

enum PeriodKind: string
{
    case Historical = 'historical';
    case Current = 'current';
    case Projected = 'projected';
}
