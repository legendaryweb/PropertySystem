<?php

namespace App\Domain\Tax;

enum LineDirection: string
{
    case Inflow = 'inflow';
    case Outflow = 'outflow';
}
