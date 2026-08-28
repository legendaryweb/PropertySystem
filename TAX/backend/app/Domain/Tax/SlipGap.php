<?php

namespace App\Domain\Tax;

enum SlipGap: string
{
    case MissingDate = 'missing_date';
    case MissingKind = 'missing_kind';
    case MissingSupplier = 'missing_supplier';
    case MissingItems = 'missing_items';
    case MissingItemAmount = 'missing_item_amount';
    case UnknownItem = 'unknown_item';
    case TotalMismatch = 'total_mismatch';
}
