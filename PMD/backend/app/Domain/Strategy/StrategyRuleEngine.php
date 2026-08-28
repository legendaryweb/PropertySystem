<?php

namespace App\Domain\Strategy;

final class StrategyRuleEngine
{
    public const VERSION = '1';

    /**
     * @param  array<string, int>  $actuals  keyed by StrategyRuleKey value
     * @param  list<StrategyRule>  $rules
     * @return list<StrategyEvaluation>
     */
    public function evaluate(array $actuals, array $rules): array
    {
        $out = [];
        foreach ($rules as $rule) {
            if (! array_key_exists($rule->key->value, $actuals)) {
                $out[] = new StrategyEvaluation(
                    $rule->key,
                    StrategyStatus::RequiresReview,
                    $rule->threshold,
                    0,
                    "Rule {$rule->key->value} cannot be evaluated — missing actual.",
                );

                continue;
            }

            $actual = $actuals[$rule->key->value];
            $status = $this->status($rule, $actual);
            $out[] = new StrategyEvaluation(
                $rule->key,
                $status,
                $rule->threshold,
                $actual,
                "{$rule->key->value}: actual {$actual} against threshold {$rule->threshold} is {$status->value}.",
            );
        }

        return $out;
    }

    private function status(StrategyRule $rule, int $actual): StrategyStatus
    {
        $higherIsWorse = match ($rule->key) {
            StrategyRuleKey::TargetLtv,
            StrategyRuleKey::MaximumLtv,
            StrategyRuleKey::MaximumDebtService,
            StrategyRuleKey::VacancyAssumption => true,
            default => false,
        };

        if ($higherIsWorse) {
            if ($actual > $rule->threshold) {
                return StrategyStatus::Warning;
            }
            if ($actual > $rule->threshold - $rule->watchBand) {
                return StrategyStatus::Watch;
            }

            return StrategyStatus::Healthy;
        }

        if ($actual < $rule->threshold) {
            return StrategyStatus::Warning;
        }
        if ($actual < $rule->threshold + $rule->watchBand) {
            return StrategyStatus::Watch;
        }

        return StrategyStatus::Healthy;
    }
}
