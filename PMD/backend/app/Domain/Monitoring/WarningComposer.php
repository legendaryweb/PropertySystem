<?php

namespace App\Domain\Monitoring;

use App\Domain\Finance\ValueLabel;
use App\Domain\Strategy\StrategyEvaluation;
use App\Domain\Strategy\StrategyStatus;

final class WarningComposer
{
    /**
     * @param  list<Detection>  $detections
     * @param  list<StrategyEvaluation>  $strategy
     * @return list<array{code: string, label: string, wording: string, actual_cents: int, threshold_cents: int}>
     */
    public function compose(array $detections, array $strategy): array
    {
        $rows = [];
        foreach ($detections as $detection) {
            $rows[] = [
                'code' => $detection->code,
                'label' => $detection->label->value,
                'wording' => $detection->wording,
                'actual_cents' => $detection->actualCents,
                'threshold_cents' => $detection->thresholdCents,
            ];
        }
        foreach ($strategy as $evaluation) {
            if (in_array($evaluation->status, [StrategyStatus::Warning, StrategyStatus::RequiresReview, StrategyStatus::Watch], true)) {
                $rows[] = [
                    'code' => 'strategy_'.$evaluation->key->value,
                    'label' => $evaluation->status === StrategyStatus::RequiresReview
                        ? ValueLabel::RequiresReview->value
                        : ValueLabel::Warning->value,
                    'wording' => $evaluation->wording,
                    'actual_cents' => $evaluation->actual,
                    'threshold_cents' => $evaluation->threshold,
                ];
            }
        }

        return $rows;
    }
}
