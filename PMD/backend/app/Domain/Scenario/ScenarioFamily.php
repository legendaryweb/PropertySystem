<?php

namespace App\Domain\Scenario;

enum ScenarioFamily: string
{
    case Bond = 'bond';
    case Rental = 'rental';
    case Interest = 'interest';
    case Expense = 'expense';
    case Acquisition = 'acquisition';
}
