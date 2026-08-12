<?php

namespace App\Services;

use App\Contracts\FinancialCalculatorInterface;
use App\Domain\Financial\FinancialInputs;
use App\Domain\Financial\SaFinancialCalculator;
use App\Domain\Investment\InvestmentEngine;
use App\Domain\Investment\InvestmentInputs;
use App\Domain\Knowledge\TimelineEventType;
use App\Domain\Risk\RiskEngine;
use App\Models\CalculationSnapshot;
use App\Models\Property;
use App\Services\Knowledge\TimelineService;
use Illuminate\Database\Eloquent\Model;

class CalculationService
{
    public function __construct(
        private FinancialCalculatorInterface $financialCalculator,
        private RiskEngine $riskEngine,
        private InvestmentEngine $investmentEngine,
        private TimelineService $timelineService,
    ) {}

    public function runFinancial(Property $property, int $userId, FinancialInputs $inputs): CalculationSnapshot
    {
        $result = $this->financialCalculator->calculate($inputs);

        return $this->storeSnapshot(
            userId: $userId,
            engine: 'financial',
            engineVersion: SaFinancialCalculator::VERSION,
            entityType: 'property',
            entityId: $property->id,
            inputs: $inputs->toArray(),
            outputs: $result->toArray(),
            property: $property,
            userIdForTimeline: $userId,
        );
    }

    public function runRisk(Property $property, int $userId, array $categoryScores = [], float $confidence = 0.5): CalculationSnapshot
    {
        $scores = $this->defaultRiskScores($property, $categoryScores);
        $result = $this->riskEngine->calculate($scores, confidence: $confidence);

        return $this->storeSnapshot(
            userId: $userId,
            engine: 'risk',
            engineVersion: RiskEngine::VERSION,
            entityType: 'property',
            entityId: $property->id,
            inputs: ['category_scores' => $scores, 'confidence' => $confidence],
            outputs: $result->toArray(),
            property: $property,
            userIdForTimeline: $userId,
        );
    }

    public function runInvestment(Property $property, int $userId, InvestmentInputs $inputs): CalculationSnapshot
    {
        $result = $this->investmentEngine->calculate($inputs);

        return $this->storeSnapshot(
            userId: $userId,
            engine: 'investment',
            engineVersion: InvestmentEngine::VERSION,
            entityType: 'property',
            entityId: $property->id,
            inputs: $inputs->toArray(),
            outputs: $result->toArray(),
            property: $property,
            userIdForTimeline: $userId,
        );
    }

    /**
     * @param  array<string, mixed>  $inputs
     * @param  array<string, mixed>  $outputs
     */
    private function storeSnapshot(
        int $userId,
        string $engine,
        string $engineVersion,
        string $entityType,
        int $entityId,
        array $inputs,
        array $outputs,
        Property $property,
        int $userIdForTimeline,
    ): CalculationSnapshot {
        $snapshot = CalculationSnapshot::query()->create([
            'user_id' => $userId,
            'engine' => $engine,
            'engine_version' => $engineVersion,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'inputs' => $inputs,
            'outputs' => $outputs,
            'calculated_at' => now(),
        ]);

        $this->timelineService->append(
            entityType: 'property',
            entityId: $property->id,
            eventType: TimelineEventType::CalculationRun,
            payload: ['engine' => $engine, 'snapshot_id' => $snapshot->id],
            createdBy: $userIdForTimeline,
        );

        return $snapshot;
    }

    /**
     * @param  array<string, float>  $overrides
     * @return array<string, float>
     */
    private function defaultRiskScores(Property $property, array $overrides): array
    {
        $levies = (float) ($property->monthly_levies ?? 0);
        $price = (float) ($property->listing_price ?? 1);

        $defaults = [
            'financial' => min(100, max(20, ($levies / max($price / 12, 1)) * 500)),
            'legal' => 40,
            'structural' => 35,
            'municipal' => 30,
            'rental' => 45,
            'body_corporate' => min(100, max(25, $levies > 3000 ? 70 : 40)),
            'environmental' => 25,
            'market' => 50,
        ];

        return array_merge($defaults, $overrides);
    }
}
