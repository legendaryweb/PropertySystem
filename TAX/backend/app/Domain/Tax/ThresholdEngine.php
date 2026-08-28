<?php

namespace App\Domain\Tax;

use InvalidArgumentException;

/**
 * Classifies a projected amount against a threshold into the K §8 warning
 * ladder. Bands are percentages, configurable per profile, with the K §8
 * defaults (GREEN 0–70 / AMBER 70–85 / ORANGE 85–95 / RED 95–100 / CRITICAL
 * >100).
 *
 * Classification uses exact integer cross-multiplication (`amount × 100` vs
 * `band × threshold`) so a boundary value never flips on float noise and "just
 * over 100%" is CRITICAL, never RED. The displayed percentage is rounded for
 * the wording only.
 */
final class ThresholdEngine
{
    /**
     * @param  list<int>  $bands  upper bounds of GREEN, AMBER, ORANGE, RED (percent)
     */
    public function assess(int $amountCents, int $thresholdCents, array $bands = [70, 85, 95, 100]): ThresholdResult
    {
        if ($thresholdCents <= 0) {
            throw new InvalidArgumentException('A threshold must be a positive amount.');
        }

        if (count($bands) !== 4) {
            throw new InvalidArgumentException('Exactly four band cutoffs are required.');
        }

        foreach ($bands as $i => $band) {
            if ($i > 0 && $band <= $bands[$i - 1]) {
                throw new InvalidArgumentException('Band cutoffs must be strictly ascending.');
            }
        }

        $scaled = $amountCents * 100;

        $status = match (true) {
            $scaled <= $bands[0] * $thresholdCents => ThresholdStatus::Green,
            $scaled <= $bands[1] * $thresholdCents => ThresholdStatus::Amber,
            $scaled <= $bands[2] * $thresholdCents => ThresholdStatus::Orange,
            $scaled <= $bands[3] * $thresholdCents => ThresholdStatus::Red,
            default => ThresholdStatus::Critical,
        };

        return new ThresholdResult(
            amountCents: $amountCents,
            thresholdCents: $thresholdCents,
            percentage: $amountCents / $thresholdCents * 100,
            status: $status,
        );
    }
}
