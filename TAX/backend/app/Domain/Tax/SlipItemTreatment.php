<?php

namespace App\Domain\Tax;

enum SlipItemTreatment: string
{
    case QualifyingMedical = 'qualifying_medical';
    case NotClaimable = 'not_claimable';
    case RentalRepair = 'rental_repair';
    case Unknown = 'unknown';
}
