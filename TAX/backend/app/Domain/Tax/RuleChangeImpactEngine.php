<?php

namespace App\Domain\Tax;

/**
 * Rule-change impact assessment (K §15). Given an approved rule change and the
 * stored calculations that read rule rows (§16.3), it:
 *
 *  1. identifies affected calculations by the superseded row id;
 *  2. recalculates open/future years only;
 *  3. never rewrites completed tax years; and
 *  4. flags — never silently restates — retrospective effects.
 *
 * It classifies and summarises; the actual figure recomputation is performed
 * by the deterministic engines, which already resolve the correct row per date
 * or tax year. Pure PHP — no persistence.
 */
final class RuleChangeImpactEngine
{
    /**
     * @param  list<AffectedCalculation>  $calculations
     */
    public function assess(RuleChange $change, array $calculations): RuleChangeImpactResult
    {
        $affected = array_values(array_filter(
            $calculations,
            static fn (AffectedCalculation $c): bool => $c->ruleRowId === $change->oldRowId,
        ));

        $toRecalculate = array_values(array_filter(
            $affected,
            static fn (AffectedCalculation $c): bool => ! $c->completed,
        ));

        $historical = array_values(array_filter(
            $affected,
            static fn (AffectedCalculation $c): bool => $c->completed,
        ));

        $retrospectiveReview = $change->retrospective ? $historical : [];

        return new RuleChangeImpactResult(
            change: $change,
            affected: $affected,
            toRecalculate: $toRecalculate,
            protectedHistorical: $historical,
            retrospectiveReview: $retrospectiveReview,
        );
    }
}
