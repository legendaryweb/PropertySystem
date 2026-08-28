<?php

namespace App\Domain\Strategy;

enum StrategyRuleKey: string
{
    case MinimumCashReserve = 'MINIMUM_CASH_RESERVE';
    case TargetLtv = 'TARGET_LTV';
    case MaximumLtv = 'MAXIMUM_LTV';
    case MinimumNetYield = 'MINIMUM_NET_YIELD';
    case MinimumNetCashFlow = 'MINIMUM_NET_CASH_FLOW';
    case MaximumDebtService = 'MAXIMUM_DEBT_SERVICE';
    case TargetDeposit = 'TARGET_DEPOSIT';
    case AcquisitionCostReserve = 'ACQUISITION_COST_RESERVE';
    case VacancyAssumption = 'VACANCY_ASSUMPTION';
    case MaintenanceReserve = 'MAINTENANCE_RESERVE';
    case TargetBondRepayment = 'TARGET_BOND_REPAYMENT';
}
