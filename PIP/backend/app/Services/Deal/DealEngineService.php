<?php

namespace App\Services\Deal;

use App\Domain\Deal\DealStage;
use App\Domain\Financial\FinancialInputs;
use App\Domain\Investment\InvestmentEngine;
use App\Domain\Investment\InvestmentInputs;
use App\Domain\Knowledge\TimelineEventType;
use App\Domain\Risk\RiskEngine;
use App\Jobs\SendDealDigestJob;
use App\Models\Deal;
use App\Models\Property;
use App\Models\User;
use App\Notifications\ExceptionalDealNotification;
use App\Services\CalculationService;
use App\Services\Knowledge\TimelineService;
use Illuminate\Support\Facades\Notification;

class DealEngineService
{
    public function __construct(
        private CalculationService $calculationService,
        private RiskEngine $riskEngine,
        private InvestmentEngine $investmentEngine,
        private TimelineService $timelineService,
    ) {}

    public function runPipelineForProperty(Property $property, int $userId): Deal
    {
        $deal = Deal::query()->firstOrCreate(
            ['user_id' => $userId, 'property_id' => $property->id],
            ['stage' => DealStage::Discovered],
        );

        $deal->update(['stage' => DealStage::Analysing]);

        $financial = $this->calculationService->runFinancial($property, $userId, $this->defaultFinancialInputs($property));
        $deal->update(['stage' => DealStage::Researching]);

        $risk = $this->calculationService->runRisk($property, $userId);
        $investment = $this->calculationService->runInvestment($property, $userId, new InvestmentInputs(
            netYield: (float) ($financial->outputs['net_yield'] ?? 0),
            grossYield: (float) ($financial->outputs['gross_yield'] ?? 0),
            monthlyCashFlow: (float) ($financial->outputs['monthly_cash_flow'] ?? 0),
            riskScore: (float) ($risk->outputs['score'] ?? 50),
        ));

        $compositeRank = $this->compositeRank(
            (float) ($investment->outputs['score'] ?? 0),
            (float) ($risk->outputs['score'] ?? 50),
        );

        $deal->update([
            'stage' => DealStage::Scored,
            'investment_score' => $investment->outputs['score'] ?? 0,
            'risk_score' => $risk->outputs['score'] ?? 0,
            'composite_rank' => $compositeRank,
            'metadata' => array_merge(is_array($deal->metadata) ? $deal->metadata : [], [
                'score_assumptions' => $this->scoreAssumptions(
                    is_array($financial->inputs) ? $financial->inputs : [],
                    is_array($financial->outputs) ? $financial->outputs : [],
                ),
            ]),
        ]);

        $deal->update(['stage' => DealStage::Ranked]);

        $this->timelineService->append(
            entityType: 'property',
            entityId: $property->id,
            eventType: TimelineEventType::DealScored,
            payload: ['deal_id' => $deal->id, 'composite_rank' => $compositeRank],
            createdBy: $userId,
        );

        if ($this->isExceptional($deal)) {
            if (config('deal.notify_enabled')) {
                $this->notify($deal);
            }
            $deal->update([
                'stage' => DealStage::Notified,
                'notified' => true,
                'notified_at' => now(),
            ]);
        }

        return $deal->fresh(['property']);
    }

    public function runDailyScan(): void
    {
        Property::query()->with('user')->chunkById(50, function ($properties) {
            foreach ($properties as $property) {
                $this->runPipelineForProperty($property, $property->user_id);
            }
        });

        if (config('deal.notify_enabled')) {
            SendDealDigestJob::dispatch();
        }
    }

    public function dismiss(Deal $deal): Deal
    {
        $deal->update([
            'stage' => DealStage::Dismissed,
            'dismissed_at' => now(),
        ]);

        return $deal->fresh();
    }

    private function defaultFinancialInputs(Property $property): FinancialInputs
    {
        return new FinancialInputs(
            purchasePrice: (float) ($property->listing_price ?? 1_000_000),
            monthlyRent: (float) ($property->metadata['estimated_rent'] ?? 8_000),
            deposit: (float) ($property->metadata['deposit'] ?? (($property->listing_price ?? 1_000_000) * 0.1)),
            bondRateAnnual: (float) ($property->metadata['bond_rate'] ?? 10.5),
            bondTermYears: (int) ($property->metadata['bond_term_years'] ?? 20),
            monthlyLevies: (float) ($property->monthly_levies ?? 0),
            monthlyRates: (float) ($property->monthly_rates ?? 0),
            monthlyInsurance: (float) ($property->metadata['monthly_insurance'] ?? 350),
            vacancyPercent: (float) ($property->metadata['vacancy_percent'] ?? 5),
            maintenancePercent: (float) ($property->metadata['maintenance_percent'] ?? 5),
            managementPercent: (float) ($property->metadata['management_percent'] ?? 8),
        );
    }

    /**
     * @param  array<string, mixed>  $inputs
     * @param  array<string, mixed>  $outputs
     * @return array{bond_rate_percent: float|null, bond_term_years: int|null, ltv_percent: float|null, monthly_instalment: float|null}
     */
    private function scoreAssumptions(array $inputs, array $outputs): array
    {
        $purchase = (float) ($inputs['purchase_price'] ?? 0);
        $deposit = (float) ($inputs['deposit'] ?? 0);
        $principal = $purchase - $deposit;

        return [
            'bond_rate_percent' => isset($inputs['bond_rate_annual']) ? (float) $inputs['bond_rate_annual'] : null,
            'bond_term_years' => isset($inputs['bond_term_years']) ? (int) $inputs['bond_term_years'] : null,
            'ltv_percent' => $purchase > 0 ? round(($principal / $purchase) * 100, 2) : null,
            'monthly_instalment' => isset($outputs['monthly_bond']) ? (float) $outputs['monthly_bond'] : null,
        ];
    }

    private function compositeRank(float $investmentScore, float $riskScore): float
    {
        $riskAdjusted = $investmentScore * (1 - ($riskScore / 200));

        return round($riskAdjusted, 4);
    }

    private function isExceptional(Deal $deal): bool
    {
        $minInvestment = (float) config('deal.thresholds.investment_score', 70);
        $maxRisk = (float) config('deal.thresholds.max_risk_score', 60);
        $minRank = (float) config('deal.thresholds.composite_rank', 65);

        return (float) $deal->investment_score >= $minInvestment
            && (float) $deal->risk_score <= $maxRisk
            && (float) $deal->composite_rank >= $minRank
            && $deal->dismissed_at === null;
    }

    private function notify(Deal $deal): void
    {
        $user = User::query()->find($deal->user_id);

        if ($user !== null) {
            Notification::send($user, new ExceptionalDealNotification($deal));
        }
    }
}
