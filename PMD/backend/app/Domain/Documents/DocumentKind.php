<?php

namespace App\Domain\Documents;

/**
 * Financial evidence kinds that PMD stores (L §18).
 * Kind is a catalogue, not a free-text label.
 */
enum DocumentKind: string
{
    case BondStatement = 'bond_statement';
    case BankStatement = 'bank_statement';
    case Lease = 'lease';
    case RentalStatement = 'rental_statement';
    case LevyStatement = 'levy_statement';
    case SpecialLevyResolution = 'special_levy_resolution';
    case MunicipalBill = 'municipal_bill';
    case InsuranceSchedule = 'insurance_schedule';
    case MaintenanceInvoice = 'maintenance_invoice';
    case PurchaseAgreement = 'purchase_agreement';
    case TransferAccount = 'transfer_account';
    case RateChangeLetter = 'rate_change_letter';
    case ValuationReport = 'valuation_report';
    case Other = 'other';
}
