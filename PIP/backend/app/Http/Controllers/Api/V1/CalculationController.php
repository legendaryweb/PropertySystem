<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Financial\FinancialInputs;
use App\Domain\Investment\InvestmentInputs;
use App\Http\Controllers\Controller;
use App\Http\Requests\Calculation\RunFinancialCalculationRequest;
use App\Http\Requests\Calculation\RunInvestmentCalculationRequest;
use App\Http\Requests\Calculation\RunRiskCalculationRequest;
use App\Http\Resources\CalculationSnapshotResource;
use App\Models\Property;
use App\Services\CalculationService;
use Illuminate\Http\Request;

class CalculationController extends Controller
{
    public function __construct(
        private CalculationService $calculationService,
    ) {}

    public function financial(RunFinancialCalculationRequest $request, Property $property): CalculationSnapshotResource
    {
        abort_if($property->user_id !== $request->user()->id, 403);

        $inputs = new FinancialInputs(
            purchasePrice: (float) $request->input('purchase_price', $property->listing_price ?? 0),
            monthlyRent: (float) $request->input('monthly_rent'),
            deposit: (float) $request->input('deposit'),
            bondRateAnnual: (float) $request->input('bond_rate_annual'),
            bondTermYears: (int) $request->input('bond_term_years'),
            monthlyLevies: (float) $request->input('monthly_levies', $property->monthly_levies ?? 0),
            monthlyRates: (float) $request->input('monthly_rates', $property->monthly_rates ?? 0),
            monthlyInsurance: (float) $request->input('monthly_insurance'),
            vacancyPercent: (float) $request->input('vacancy_percent'),
            maintenancePercent: (float) $request->input('maintenance_percent'),
            managementPercent: (float) $request->input('management_percent'),
            entityType: $request->input('entity_type', 'natural_person'),
            discountRate: (float) $request->input('discount_rate', 10.0),
        );

        $snapshot = $this->calculationService->runFinancial($property, $request->user()->id, $inputs);

        return new CalculationSnapshotResource($snapshot);
    }

    public function risk(RunRiskCalculationRequest $request, Property $property): CalculationSnapshotResource
    {
        abort_if($property->user_id !== $request->user()->id, 403);

        $snapshot = $this->calculationService->runRisk(
            $property,
            $request->user()->id,
            $request->input('category_scores', []),
            (float) $request->input('confidence', 0.5),
        );

        return new CalculationSnapshotResource($snapshot);
    }

    public function investment(RunInvestmentCalculationRequest $request, Property $property): CalculationSnapshotResource
    {
        abort_if($property->user_id !== $request->user()->id, 403);

        $inputs = new InvestmentInputs(
            netYield: (float) $request->input('net_yield'),
            grossYield: (float) $request->input('gross_yield'),
            monthlyCashFlow: (float) $request->input('monthly_cash_flow'),
            riskScore: (float) $request->input('risk_score'),
            locationScore: (float) $request->input('location_score', 50),
            growthPotential: (float) $request->input('growth_potential', 50),
            liquidityScore: (float) $request->input('liquidity_score', 50),
            confidence: (float) $request->input('confidence', 0.5),
        );

        $snapshot = $this->calculationService->runInvestment($property, $request->user()->id, $inputs);

        return new CalculationSnapshotResource($snapshot);
    }
}
