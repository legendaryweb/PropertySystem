<?php

namespace App\Domain\Tax;

enum SlipKind: string
{
    case Medical = 'medical';
    case Property = 'property';
    case Unknown = 'unknown';
}
