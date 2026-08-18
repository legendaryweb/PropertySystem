<?php

namespace App\Domain\TaxRules;

/**
 * Chooses among resolvable rows that already match a query.
 *
 * A same-period correction leaves a SUPERSEDED row whose dates still cover
 * the historical instant, plus a new ACTIVE row. Picking arbitrarily would
 * be a wrong number (RF-018). Prefer the single ACTIVE row; fall back to a
 * unique SUPERSEDED row for closed historical years; throw if more than one
 * row remains in the chosen status.
 *
 * @internal
 */
final class RuleCandidatePicker
{
    /**
     * @param  list<array{status: string, row: mixed}>  $candidates
     * @param  callable(int): never  $ambiguous
     * @param  callable(): never  $missing
     */
    public static function pick(
        array $candidates,
        callable $ambiguous,
        callable $missing,
    ): mixed {
        if ($candidates === []) {
            $missing();
        }

        $active = array_values(array_filter(
            $candidates,
            static fn (array $c): bool => $c['status'] === RuleStatus::Active->value,
        ));

        if (count($active) === 1) {
            return $active[0]['row'];
        }

        if (count($active) > 1) {
            $ambiguous(count($active));
        }

        if (count($candidates) === 1) {
            return $candidates[0]['row'];
        }

        $ambiguous(count($candidates));
    }
}
