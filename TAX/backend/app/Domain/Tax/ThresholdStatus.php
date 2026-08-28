<?php

namespace App\Domain\Tax;

/**
 * Utilisation ladder for a monitored threshold (K §8). GREEN through CRITICAL
 * warn *before* the threshold is exceeded, never after.
 */
enum ThresholdStatus: string
{
    case Green = 'GREEN';
    case Amber = 'AMBER';
    case Orange = 'ORANGE';
    case Red = 'RED';
    case Critical = 'CRITICAL';
}
