<?php

namespace App\Domain\Auth;

enum Ability: string
{
    case PmdRead = 'pmd:read';
    case PmdWrite = 'pmd:write';
    case PmdAdmin = 'pmd:admin';
    case PmdIngest = 'pmd:ingest';
}
