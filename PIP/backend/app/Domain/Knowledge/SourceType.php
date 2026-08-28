<?php

namespace App\Domain\Knowledge;

enum SourceType: string
{
    case Manual = 'manual';
    case Document = 'document';
    case Listing = 'listing';
    case Inspection = 'inspection';
    case Web = 'web';
    case Email = 'email';
    case Phone = 'phone';
    case Ai = 'ai';
    case Hermes = 'hermes';
    case Other = 'other';
}
