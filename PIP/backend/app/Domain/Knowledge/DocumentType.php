<?php

namespace App\Domain\Knowledge;

enum DocumentType: string
{
    case AgmMinutes = 'agm_minutes';
    case FinancialStatement = 'financial_statement';
    case InspectionReport = 'inspection_report';
    case MunicipalNotice = 'municipal_notice';
    case Listing = 'listing';
    case Contract = 'contract';
    case Image = 'image';
    case Email = 'email';
    case Other = 'other';
}
