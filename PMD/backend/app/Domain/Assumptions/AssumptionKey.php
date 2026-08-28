<?php

namespace App\Domain\Assumptions;

enum AssumptionKey: string
{
    case BondProjectionRate = 'BOND_PROJECTION_RATE';
    case VacancyRate = 'VACANCY_RATE';
    case MaintenanceReserve = 'MAINTENANCE_RESERVE';
    case GrowthRate = 'GROWTH_RATE';
    case DepositPercent = 'DEPOSIT_PERCENT';
    case MonthlyAccumulation = 'MONTHLY_ACCUMULATION';
    case AvailableCash = 'AVAILABLE_CASH';
    case ArrearsTolerance = 'ARREARS_TOLERANCE';
    case ExpenseIncreaseMargin = 'EXPENSE_INCREASE_MARGIN';
    case ValuationFreshnessDays = 'VALUATION_FRESHNESS_DAYS';
    case StatementFreshnessDays = 'STATEMENT_FRESHNESS_DAYS';
    case LeaseFreshnessDays = 'LEASE_FRESHNESS_DAYS';
}
