<?php

namespace App\Domain\Operations;

enum ExpenseCategory: string
{
    case Levy = 'levy';
    case SpecialLevy = 'special_levy';
    case Rates = 'rates';
    case MunicipalTax = 'municipal_tax';
    case Insurance = 'insurance';
    case Maintenance = 'maintenance';
    case Repair = 'repair';
    case Management = 'management';
    case Utilities = 'utilities';
    case Legal = 'legal';
    case Other = 'other';
}
