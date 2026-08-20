<?php

namespace App\Domain\Tax;

/**
 * The outcome of a rule-change impact assessment (K §15).
 *
 * - `affected` — every calculation that read the superseded row.
 * - `toRecalculate` — affected calculations in open/future years.
 * - `protectedHistorical` — affected calculations in completed years, which
 *   are never rewritten.
 * - `retrospectiveReview` — completed-year calculations where the change is
 *   retrospective; flagged for review, not silently restated.
 *
 * `projectedTaxImpactCents` is the aggregate recalculated delta over the open
 * years, supplied by the caller after re-running the engines (K §15 item 6).
 */
final class RuleChangeImpactResult
{
    /**
     * @param  list<AffectedCalculation>  $affected
     * @param  list<AffectedCalculation>  $toRecalculate
     * @param  list<AffectedCalculation>  $protectedHistorical
     * @param  list<AffectedCalculation>  $retrospectiveReview
     */
    public function __construct(
        public readonly RuleChange $change,
        public readonly array $affected,
        public readonly array $toRecalculate,
        public readonly array $protectedHistorical,
        public readonly array $retrospectiveReview,
        public readonly ?int $projectedTaxImpactCents = null,
    ) {}

    /**
     * The K §15 change-summary shape.
     */
    public function summary(): string
    {
        $lines = [
            'Tax Rule Change Detected',
            'Rule: '.$this->change->ruleName,
            'Previous: '.$this->change->previousValue.' → New: '.$this->change->newValue,
            'Effective: '.$this->change->effectiveFrom->format('Y-m-d'),
        ];

        if ($this->affected === []) {
            $lines[] = 'Affected calculations: none';
        } else {
            $lines[] = 'Affected calculations: '.$this->labels($this->affected);
        }

        if ($this->toRecalculate !== []) {
            $lines[] = 'Recalculated (open/future years): '.$this->labels($this->toRecalculate);
        }

        if ($this->retrospectiveReview !== []) {
            $lines[] = 'Flagged for review (retrospective effect, not restated): '.$this->labels($this->retrospectiveReview);
        }

        if ($this->projectedTaxImpactCents !== null) {
            $lines[] = 'Projected tax impact: R'.Money::formatted($this->projectedTaxImpactCents);
        }

        return implode("\n", $lines);
    }

    /**
     * @param  list<AffectedCalculation>  $calculations
     */
    private function labels(array $calculations): string
    {
        return implode(', ', array_map(
            static fn (AffectedCalculation $c): string => $c->label,
            $calculations,
        ));
    }
}
