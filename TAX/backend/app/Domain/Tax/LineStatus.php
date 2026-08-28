<?php

namespace App\Domain\Tax;

enum LineStatus: string
{
    case Proposed = 'proposed';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';
}
