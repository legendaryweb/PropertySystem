<?php

namespace App\Domain\Operations;

enum RecordStatus: string
{
    case Proposed = 'proposed';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';
}
