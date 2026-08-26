<?php

namespace App\Domain\Strategy;

enum StrategyStatus: string
{
    case Healthy = 'HEALTHY';
    case Watch = 'WATCH';
    case Warning = 'WARNING';
    case RequiresReview = 'REQUIRES REVIEW';
}
