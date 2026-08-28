<?php

namespace App\Domain\Operations;

enum ImprovementKind: string
{
    case Solar = 'solar';
    case Inverter = 'inverter';
    case Security = 'security';
    case Other = 'other';
}
