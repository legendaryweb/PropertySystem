<?php

namespace App\Domain\Deal;

enum DealStage: string
{
    case Discovered = 'discovered';
    case Analysing = 'analysing';
    case Researching = 'researching';
    case Scored = 'scored';
    case Ranked = 'ranked';
    case Notified = 'notified';
    case Dismissed = 'dismissed';
}
