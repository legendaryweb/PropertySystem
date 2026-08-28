<?php

namespace App\Domain\Operations;

enum OtherIncomeKind: string
{
    case Parking = 'parking';
    case UtilitiesRecovery = 'utilities_recovery';
    case Signage = 'signage';
    case PrepaidRecovery = 'prepaid_recovery';
    case Other = 'other';
}
