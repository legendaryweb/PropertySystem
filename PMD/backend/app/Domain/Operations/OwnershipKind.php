<?php

namespace App\Domain\Operations;

enum OwnershipKind: string
{
    case Personal = 'personal';
    case Company = 'company';
    case Trust = 'trust';
    case Partnership = 'partnership';
}
